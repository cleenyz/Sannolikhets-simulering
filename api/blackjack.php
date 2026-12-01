<?php
/*
    api/blackjack.php
    Hela blackjack-spelet körs på servern. Leken och dealerns dolda kort
    finns bara här, så spelaren kan inte fuska genom att titta i webbläsaren.

    MULTIHAND: spelaren väljer 1-4 händer (platser) och spelar dem alla
    mot samma dealer, med samma insats på varje plats.

    Samma regler som simuleringen (lib/simulation.php):
        - ny blandad lek (52 kort) varje runda
        - dealern drar till 17 och stannar på alla 17
        - blackjack betalar 3:2, lika = insatsen tillbaka
        - DOUBLE: på två kort (även efter split), dubbel insats, exakt ett kort till
        - SPLIT: två kort med samma värde, en gång per plats. Delade ess får ett kort var.
        - 21 efter split räknas inte som blackjack (betalar 1:1)

    Tar emot:  {"action": "deal", "bet": 100, "spots": 3}   ny runda: 3 händer à 100
               {"action": "hit" / "stand" / "double" / "split"}   drag för handen som spelas
               {"action": "state"}                          pågående runda (om sidan laddas om)

    Varje plats sparas som en egen omgång i databasen.

    Kort är heltal 0-51:  kort % 13 = valör (0 = ess),  kort / 13 = färg.
*/

require __DIR__ . '/../includes/game.php';                 // fail(), readInput(), readBet(), saveRound()
require __DIR__ . '/../lib/simulation.php';                // bjTotal(), bjValue(): SAMMA räkning som simuleringen

session_start();                                           // rundan sparas i sessionen mellan klicken

const MAX_SPOTS = 4;                                       // max antal händer samtidigt


/* ---------- KORT OCH HÄNDER ---------- */

/* Drar ett slumpat kort ur leken och tar bort det, så det inte kan komma igen. */
function drawCard(array &$deck): int                       // & = vi ändrar själva leken, inte en kopia
{
    if (count($deck) === 0) {                              // nästan omöjligt, men med 4 händer och split
        $deck = range(0, 51);                              // kan leken ta slut: blanda då en ny
    }
    $i    = random_int(0, count($deck) - 1);               // slumpa en plats i leken (säker slump)
    $card = $deck[$i];                                     // kortet på den platsen
    array_splice($deck, $i, 1);                            // ta bort kortet ur leken
    return $card;                                          // ge tillbaka kortet
}

/* Skapar en hand. $spot = vilken plats (0-3) den ligger på. */
function newHand(int $spot, array $cards, int $bet): array
{
    return ['spot' => $spot, 'cards' => $cards, 'bet' => $bet, 'done' => false];   // done = spelaren är klar
}

/* Summan av alla insatser på bordet (kan ha ökat av double/split). */
function tableBet(array $game): int
{
    $sum = 0;
    foreach ($game['hands'] as $h) {
        $sum += $h['bet'];
    }
    return $sum;
}

/* Får handen som spelas dubblas? Bara på de två första korten. */
function canDouble(array $game): bool
{
    $h = $game['hands'][$game['active']];                  // handen som spelas nu
    return count($h['cards']) === 2 && !$h['done'];
}

/* Får handen som spelas splittas? En gång per plats, två kort med samma värde. */
function canSplit(array $game): bool
{
    $h     = $game['hands'][$game['active']];              // handen som spelas nu
    $count = 0;                                            // hur många händer finns på platsen?
    foreach ($game['hands'] as $other) {
        if ($other['spot'] === $h['spot']) {
            $count++;
        }
    }
    return $count === 1                                    // platsen är inte redan splittad
        && count($h['cards']) === 2                        // exakt två kort
        && bjValue($h['cards'][0]) === bjValue($h['cards'][1]);   // samma värde (K och Q = 10 och 10)
}

/* Kollar att spelaren har råd att lägga $extra till på bordet. */
function checkMoney(array $game, int $extra): void
{
    if ((float) currentPlayer()['balance'] < tableBet($game) + $extra) {   // saldot räcker inte
        fail('Du har inte tillräckligt med saldo för det.');
    }
}


/* ---------- SVAR TILL WEBBLÄSAREN ---------- */

/* Det webbläsaren får se. Under rundan döljs dealerns andra kort. */
function view(array $game, bool $done): array
{
    $dealer = $done ? $game['dealer'] : [$game['dealer'][0]];   // dolt kort skickas inte alls
    $hands  = [];

    foreach ($game['hands'] as $h) {
        $hands[] = [
            'spot'   => $h['spot'],                        // vilken plats
            'cards'  => $h['cards'],                       // korten
            'bet'    => $h['bet'],                         // insatsen på handen
            'total'  => bjTotal($h['cards'])[0],           // summan
            'result' => $h['result'] ?? null,              // bara satt när rundan är slut
            'net'    => $h['net'] ?? null,                 // vinst/förlust för handen
        ];
    }

    return [
        'bet'         => $game['bet'],                     // insats per plats
        'spots'       => $game['spots'],                   // antal platser
        'hands'       => $hands,                           // alla händer, plats för plats
        'active'      => $game['active'],                  // vilken hand som spelas nu
        'dealer'      => $dealer,                          // dealerns kort som syns
        'dealerTotal' => bjTotal($dealer)[0],              // summan av dealerns synliga kort
        'canDouble'   => !$done && canDouble($game),       // ska Double-knappen vara på?
        'canSplit'    => !$done && canSplit($game),        // ska Split-knappen vara på?
        'done'        => $done,                            // är rundan slut?
    ];
}


/* ---------- RUNDANS SLUT ---------- */

/* Rundan är slut: spara varje plats som en omgång i databasen och svara. */
function endGame(array $game): void
{
    unset($_SESSION['bj']);                                // rundan är slut, ta bort den ur sessionen
    $dealer  = bjTotal($game['dealer'])[0];                // dealerns summa, till texten i databasen
    $balance = 0;                                          // saldot efter sista sparningen

    for ($spot = 0; $spot < $game['spots']; $spot++) {     // en sparad omgång per plats
        $bet   = 0;                                        // platsens insats (dubbel/split räknas med)
        $net   = 0;                                        // platsens resultat
        $parts = [];                                       // t.ex. "win 20"
        foreach ($game['hands'] as $h) {
            if ($h['spot'] === $spot) {
                $bet    += $h['bet'];
                $net    += $h['net'];
                $parts[] = $h['result'] . ' ' . bjTotal($h['cards'])[0];
            }
        }
        $detail  = implode(', ', $parts) . ' mot ' . $dealer;   // t.ex. "win 20, bust 24 mot 18"
        $balance = saveRound('blackjack', $bet, $net, $detail);   // ändrar saldot
    }

    $out            = view($game, true);                   // alla kort syns nu
    $out['balance'] = $balance;                            // nytt saldo
    echo json_encode($out);
    exit;
}

/* Alla händer är klara: dealern spelar och varje hand jämförs med dealern. */
function finish(array $game): void
{
    $needDealer = false;                                   // behöver dealern dra?
    foreach ($game['hands'] as $h) {
        if (!isset($h['result']) && bjTotal($h['cards'])[0] <= 21) {
            $needDealer = true;                            // minst en hand som inte är tjock eller blackjack
        }
    }

    if ($needDealer) {
        while (bjTotal($game['dealer'])[0] < 17) {         // under 17: dealern MÅSTE dra
            $game['dealer'][] = drawCard($game['deck']);
        }
    }

    $d = bjTotal($game['dealer'])[0];                      // dealerns summa

    foreach ($game['hands'] as $i => $h) {
        if (isset($h['result'])) {
            continue;                                      // blackjack är redan avgjord
        }

        $p   = bjTotal($h['cards'])[0];                    // handens summa
        $bet = $h['bet'];                                  // handens insats

        if ($p > 21) {
            $result = 'bust';  $net = -$bet;               // tjock: förlorar alltid
        } elseif ($d > 21 || $p > $d) {
            $result = 'win';   $net = $bet;                // dealern tjock eller handen högre
        } elseif ($p === $d) {
            $result = 'push';  $net = 0;                   // lika
        } else {
            $result = 'lose';  $net = -$bet;               // dealern högre
        }

        $game['hands'][$i]['result'] = $result;            // spara resultatet på handen
        $game['hands'][$i]['net']    = $net;
    }

    endGame($game);
}

/* Går vidare till nästa hand som inte är klar. Finns ingen: rundan avgörs. */
function nextHand(array $game): void
{
    foreach ($game['hands'] as $i => $h) {
        if (bjTotal($h['cards'])[0] >= 21) {               // 21 eller tjock: inget mer att göra
            $game['hands'][$i]['done'] = true;
        }

        if (!$game['hands'][$i]['done']) {                 // första handen som inte är klar
            $game['active'] = $i;                          // den spelas nu
            $_SESSION['bj'] = $game;                       // spara till nästa klick
            echo json_encode(view($game, false));          // visa läget
            exit;
        }
    }

    finish($game);                                         // alla händer klara
}


/* ---------- HANDLINGAR ---------- */

$input  = readInput();                                     // det webbläsaren skickade
$action = $input['action'] ?? '';                          // vad spelaren vill göra
$game   = $_SESSION['bj'] ?? null;                         // pågående runda, eller null


/* STATE: sidan laddades om */
if ($action === 'state') {
    echo json_encode($game ? view($game, false) : ['active' => false]);   // rundan, eller "ingen runda"
    exit;
}


/* DEAL: ny runda */
if ($action === 'deal') {

    if ($game) {                                           // man får inte "fly" från en dålig hand
        fail('Spela klart rundan först.');
    }

    $bet   = readBet($input);                              // insats per plats: heltal, minst 1
    $spots = (int) ($input['spots'] ?? 1);                 // antal platser

    if ($spots < 1 || $spots > MAX_SPOTS) {
        fail('Välj 1-' . MAX_SPOTS . ' händer.');
    }
    if ((float) currentPlayer()['balance'] < $bet * $spots) {   // råd med alla platser?
        fail('Du har inte tillräckligt med saldo.');
    }

    $game = [
        'bet'    => $bet,                                  // insats per plats
        'spots'  => $spots,                                // antal platser
        'deck'   => range(0, 51),                          // ny full lek: kort 0-51
        'dealer' => [],                                    // dealerns kort
        'hands'  => [],                                    // en hand per plats
        'active' => 0,                                     // handen som spelas
    ];

    for ($spot = 0; $spot < $spots; $spot++) {
        $game['hands'][] = newHand($spot, [], $bet);       // tom hand på varje plats
    }

    foreach ($game['hands'] as $i => $h) {                 // given som vid ett riktigt bord:
        $game['hands'][$i]['cards'][] = drawCard($game['deck']);   // ett kort till varje plats,
    }
    $game['dealer'][] = drawCard($game['deck']);           // ett till dealern,
    foreach ($game['hands'] as $i => $h) {
        $game['hands'][$i]['cards'][] = drawCard($game['deck']);   // ett till varje plats,
    }
    $game['dealer'][] = drawCard($game['deck']);           // och dealerns dolda kort

    $dealerBJ = bjTotal($game['dealer'])[0] === 21;        // dealern har blackjack?

    foreach ($game['hands'] as $i => $h) {
        $playerBJ = bjTotal($h['cards'])[0] === 21;        // handen har blackjack?

        if ($playerBJ && $dealerBJ) {
            $result = 'push';      $net = 0;               // båda: lika
        } elseif ($playerBJ) {
            $result = 'blackjack'; $net = 1.5 * $bet;      // 3:2 -> vinst 1,5 × insatsen
        } elseif ($dealerBJ) {
            $result = 'lose';      $net = -$bet;           // dealern har blackjack
        } else {
            continue;                                      // ingen blackjack: handen spelas som vanligt
        }

        $game['hands'][$i]['result'] = $result;            // handen är avgjord direkt
        $game['hands'][$i]['net']    = $net;
        $game['hands'][$i]['done']   = true;
    }

    if ($dealerBJ) {
        endGame($game);                                    // dealerns blackjack avgör hela rundan
    }

    nextHand($game);                                       // spara och visa korten
}


/* Resten kräver en pågående runda */
if (!$game) {
    fail('Ingen pågående runda. Tryck på Spela.');
}

$i = $game['active'];                                      // handen som spelas nu

if ($action === 'hit') {
    $game['hands'][$i]['cards'][] = drawCard($game['deck']);   // ett kort till
    nextHand($game);                                       // nextHand ser om handen blev tjock eller 21
}

if ($action === 'stand') {
    $game['hands'][$i]['done'] = true;                     // handen är klar
    nextHand($game);
}

if ($action === 'double') {
    if (!canDouble($game)) {
        fail('Du kan bara dubbla på två kort.');
    }
    checkMoney($game, $game['hands'][$i]['bet']);          // samma insats en gång till

    $game['hands'][$i]['bet'] *= 2;                        // dubbel insats
    $game['hands'][$i]['cards'][] = drawCard($game['deck']);   // exakt ett kort till
    $game['hands'][$i]['done'] = true;                     // sedan är handen klar
    nextHand($game);
}

if ($action === 'split') {
    if (!canSplit($game)) {
        fail('Du kan bara splitta två kort med samma värde, en gång per hand.');
    }
    $bet = $game['hands'][$i]['bet'];                      // den nya handen kostar samma insats
    checkMoney($game, $bet);

    $cards = $game['hands'][$i]['cards'];                  // paret
    $spot  = $game['hands'][$i]['spot'];                   // platsen
    $aces  = bjValue($cards[0]) === 11;                    // ess-par?

    $first  = newHand($spot, [$cards[0], drawCard($game['deck'])], $bet);   // två nya händer,
    $second = newHand($spot, [$cards[1], drawCard($game['deck'])], $bet);   // ett kort var + ett nytt
    $first['done']  = $aces;                               // delade ess: bara ett kort var
    $second['done'] = $aces;

    array_splice($game['hands'], $i, 1, [$first, $second]);   // byt ut handen mot de två nya
    nextHand($game);
}

fail('Okänd handling.');                                   // action var något annat än ovan
