<?php
$base = '../';                                    // sidan ligger i games/, så rotmappen är en nivå upp
$title = 'Blackjack';                             // namnet i webbläsarfliken
include __DIR__ . '/../includes/header.php';      // menyn, saldot och js/app.js
?>

<main>

  <!-- ===== SPELET (layout inspirerad av Stake: kontroller till vänster, bordet till höger) ===== -->
  <div class="bj-layout">                         <!-- spelet + live stats bredvid varandra -->

    <section class="bj-game">                     <!-- en panel: kontroller + bord -->

        <!-- KONTROLLER -->
        <div class="bj-controls">
            <label for="bet">Insats per hand</label>
            <div class="bj-bet">                                          <!-- insats + snabbknappar på en rad -->
                <input type="number" id="bet" min="1" value="100">
                <button class="bj-small" id="btn-half">½</button>         <!-- halvera insatsen -->
                <button class="bj-small" id="btn-x2">2×</button>          <!-- dubbla insatsen -->
            </div>

            <label>Antal händer</label>
            <div class="bj-bet">                                          <!-- − 1 + och totalen -->
                <button class="bj-small" id="btn-less">−</button>         <!-- en hand färre -->
                <span class="bj-count" id="spots">1</span>                <!-- antal händer -->
                <button class="bj-small" id="btn-more">+</button>         <!-- en hand till -->
                <span class="bj-hint" id="total-bet">Totalt 100</span>    <!-- insats × händer -->
            </div>

            <div class="bj-actions">                                      <!-- 2 × 2 knappar för dragen -->
                <button class="bj-action" id="btn-hit" disabled>Hit</button>
                <button class="bj-action" id="btn-stand" disabled>Stand</button>
                <button class="bj-action" id="btn-double" disabled>Double</button>
                <button class="bj-action" id="btn-split" disabled>Split</button>
            </div>

            <button class="button bj-play" id="btn-deal">Spela</button>   <!-- stor knapp = ny runda -->

            <p id="message" class="message">Välj insats och antal händer och tryck på Spela.</p>

            <!-- Hur ofta får man blackjack? Teorin säger 4,83 % (se informationen nedanför) -->
            <p class="stats" id="stats">Händer: 0 | Blackjack: 0</p>
        </div>

        <!-- BORDET -->
        <div class="bj-table">
            <div class="bj-shoe"></div>                                   <!-- kortleken uppe till höger -->

            <div class="bj-hand">                                         <!-- dealerns hand -->
                <span class="bj-total" id="dealer-total"></span>          <!-- dealerns summa -->
                <div class="bj-cards" id="dealer-cards"></div>            <!-- dealerns kort -->
            </div>

            <div class="bj-rules">                                        <!-- reglerna mitt på bordet, som på Stake -->
                <span>BLACKJACK BETALAR 3 TILL 2</span>
                <span>DEALERN STANNAR PÅ 17</span>
                <div class="bj-result" id="result"></div>                 <!-- +150 / −100 visas här -->
            </div>

            <!-- dina platser: 1-4 händer, varje plats får 2 händer efter split. Byggs av JS. -->
            <div class="bj-hands" id="player-hands"></div>
        </div>
    </section>

    <!-- Live stats (byggs av js/stats.js) -->
    <aside class="live-stats" id="live-stats"></aside>
  </div>

  <!-- ===== INFORMATION: hur man spelar och chanserna ===== -->
  <section class="bj-info">

    <h2>Så fungerar Blackjack</h2>

    <div class="info-grid">

        <article class="info-card">
            <h3>Reglerna</h3>
            <ul>
                <li>Du och dealern får två kort var. Ett av dealerns kort ligger dolt.</li>
                <li>Du kan spela 1–4 händer samtidigt mot samma dealer, med samma insats på varje. Varje hand avgörs för sig.</li>
                <li>Kom så nära 21 som möjligt utan att gå över. Över 21 = <b>tjock</b> och du förlorar direkt.</li>
                <li><b>Hit</b> = ta ett kort till. <b>Stand</b> = stanna.</li>
                <li>Dealern har inga val: drar under 17 och stannar på 17 eller mer.</li>
                <li>Ny blandad lek (52 kort) varje runda.</li>
            </ul>
        </article>

        <article class="info-card">
            <h3>Kortens värde</h3>
            <ul>
                <li>2–10 är värda sin siffra.</li>
                <li>Knekt, dam och kung är värda 10.</li>
                <li>Ess är värt 11, eller 1 om summan annars blir över 21.</li>
                <li>En hand där esset räknas som 11 kallas <b>mjuk</b> (t.ex. ess + 6 = mjuk 17). Den kan inte bli tjock av ett kort till.</li>
            </ul>
        </article>

        <article class="info-card">
            <h3>Utbetalning (odds)</h3>
            <table>
                <tr><th>Utfall</th><th>Odds</th><th>Netto per 100 kr</th></tr>
                <tr><td>Blackjack (ess + tiokort)</td><td>3:2</td><td class="pos">+150</td></tr>
                <tr><td>Vinst</td><td>1:1</td><td class="pos">+100</td></tr>
                <tr><td>Vinst efter Double</td><td>1:1 på 200</td><td class="pos">+200</td></tr>
                <tr><td>Lika (push)</td><td>–</td><td>0</td></tr>
                <tr><td>Förlust eller tjock</td><td>–</td><td class="neg">−100</td></tr>
            </table>
            <p class="note">Efter Split räknas varje hand för sig. 21 efter split är inte blackjack och betalar 1:1.</p>
        </article>

        <article class="info-card wide">
            <h3>Double och Split</h3>
            <div class="info-cols">
                <div>
                    <p><b>Double</b> = dubbla insatsen, få <b>exakt ett</b> kort till och stanna. Går bara på de två första korten. Bra när du har 10 eller 11, då är chansen stor att nästa kort är ett tiokort.</p>
                </div>
                <div>
                    <p><b>Split</b> = har du två kort med samma värde (t.ex. 8 + 8) delas de till två händer. Den nya handen kostar en insats till. Varje hand får ett nytt kort och spelas för sig. Du får splitta en gång, och dubbla efter split. Delade ess får bara ett kort var.</p>
                </div>
            </div>
        </article>

    </div>

    <h2>Chanserna</h2>

    <div class="info-grid">

        <article class="info-card">
            <h3>Chansen att få blackjack</h3>
            <p>Du behöver ett ess (4 av 52 kort) och ett tiokort (16 av 51 kvar), i valfri ordning:</p>
            <p class="formula">P = 2 · 4/52 · 16/51 = 128/2652 ≈ <b>4,83 %</b></p>
            <p>Ungefär en gång på 21 händer. Rutan under knapparna visar hur ofta <i>du</i> har fått det, så du kan jämföra med teorin.</p>
        </article>

        <article class="info-card">
            <h3>Chansen att bli tjock om du tar ett kort</h3>
            <p>Med en hård hand: räkna de valörer som tar dig över 21. Tiokort finns 4 gånger (10, J, Q, K).</p>
            <table>
                <tr><th>Din summa</th><th>Kort som gör dig tjock</th><th>Chans</th></tr>
                <tr><td>12</td><td>10, J, Q, K</td><td>16/52 ≈ 31 %</td></tr>
                <tr><td>13</td><td>9 och uppåt</td><td>20/52 ≈ 38 %</td></tr>
                <tr><td>14</td><td>8 och uppåt</td><td>24/52 ≈ 46 %</td></tr>
                <tr><td>15</td><td>7 och uppåt</td><td>28/52 ≈ 54 %</td></tr>
                <tr><td>16</td><td>6 och uppåt</td><td>32/52 ≈ 62 %</td></tr>
                <tr><td>17</td><td>5 och uppåt</td><td>36/52 ≈ 69 %</td></tr>
            </table>
            <p class="note">Ungefärligt: korten som redan ligger på bordet saknas i leken.</p>
        </article>

        <article class="info-card">
            <h3>Hur ofta blir dealern tjock?</h3>
            <p>Beror på dealerns synliga kort. Simulerat med 5 000 000 händer:</p>
            <table>
                <tr><th>Dealern visar</th><th>Blir tjock</th></tr>
                <tr><td>2 / 3 / 4</td><td>35 % / 38 % / 40 %</td></tr>
                <tr><td>5 / 6</td><td class="pos">43 % / 42 %</td></tr>
                <tr><td>7 / 8 / 9</td><td>26 % / 24 % / 23 %</td></tr>
                <tr><td>10 / J / Q / K</td><td>21 %</td></tr>
                <tr><td>Ess</td><td class="neg">12 %</td></tr>
                <tr><td><b>Totalt</b></td><td><b>28 %</b></td></tr>
            </table>
            <p class="note">Därför stannar man ofta på 13–16 när dealern visar 2–6: dealern blir tjock ofta.</p>
        </article>

    </div>

  </section>
</main>

<script src="../js/stats.js"></script>

<script>
// ---- Inställningar ----
const CARD_DELAY = 350;     // ms mellan varje kort som delas ut
const ANIM_TIME = 450;      // ms som ett korts animation tar (samma som 0.45s i style.css)
const MAX_SPOTS = 4;        // max antal händer (samma som i api/blackjack.php)

const RANKS = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];   // valör = kort % 13
const SUITS = ['♠', '♥', '♦', '♣'];                                                  // färg  = kort / 13

// ---- Element på sidan ----
const dealerCards = document.getElementById('dealer-cards');    // raden med dealerns kort
const dealerTotal = document.getElementById('dealer-total');    // dealerns summa
const spotsEl = document.getElementById('player-hands');        // dina platser på bordet
const result = document.getElementById('result');               // +150 / −100 mitt på bordet
const message = document.getElementById('message');             // meddelandet under knapparna
const stats = document.getElementById('stats');                 // raden "Händer: ... | Blackjack: ..."
const betInput = document.getElementById('bet');                // insats per hand
const spotsText = document.getElementById('spots');             // siffran för antal händer
const totalBet = document.getElementById('total-bet');          // "Totalt 300"
const btnLess = document.getElementById('btn-less');            // −
const btnMore = document.getElementById('btn-more');            // +
const btnDeal = document.getElementById('btn-deal');            // knappen Spela
const btnHit = document.getElementById('btn-hit');              // knappen Hit
const btnStand = document.getElementById('btn-stand');          // knappen Stand
const btnDouble = document.getElementById('btn-double');        // knappen Double
const btnSplit = document.getElementById('btn-split');          // knappen Split

const live = new LiveStats(document.getElementById('live-stats'), { key: 'blackjack' });   // panelen till höger

// ---- Variabler som ändras under spelet ----
let spots = 1;              // antal händer spelaren har valt
let inHand = false;         // true medan en runda pågår
let canDouble = false;      // servern säger om Double är tillåtet just nu
let canSplit = false;       // servern säger om Split är tillåtet just nu
let step = 0;               // räknar korten i en uppdatering, så de kan komma ett i taget
let hands = 0;              // antal utdelade händer
let blackjacks = 0;         // antal blackjacks

// ---- Knapparna ----
btnDeal.onclick = () => play({ action: 'deal', bet: parseInt(betInput.value), spots: spots });   // ny runda
btnHit.onclick = () => play({ action: 'hit' });                       // ett kort till
btnStand.onclick = () => play({ action: 'stand' });                   // stanna
btnDouble.onclick = () => play({ action: 'double' });                 // dubbla
btnSplit.onclick = () => play({ action: 'split' });                   // dela paret

btnLess.onclick = () => setSpots(spots - 1);                          // en hand färre
btnMore.onclick = () => setSpots(spots + 1);                          // en hand till
betInput.oninput = () => setSpots(spots);                             // uppdatera totalen när insatsen ändras

document.getElementById('btn-half').onclick = () => {                 // ½: halva insatsen, minst 1
    betInput.value = Math.max(1, Math.floor(betInput.value / 2));
    setSpots(spots);
};
document.getElementById('btn-x2').onclick = () => {                   // 2×: dubbla insatsen
    betInput.value = Math.max(1, betInput.value * 2);
    setSpots(spots);
};


// ---- Hjälpfunktioner ----

// Sätter antal händer (1-4) och visar totalen
function setSpots(n) {
    spots = Math.min(MAX_SPOTS, Math.max(1, n));                       // håll inom 1-4
    spotsText.textContent = spots;
    totalBet.textContent = 'Totalt ' + (parseInt(betInput.value) || 0) * spots;   // insats × händer
    updateButtons();
}

// Slår på rätt knappar
function updateButtons() {
    btnDeal.disabled = inHand;                      // Spela går inte mitt i en runda
    btnHit.disabled = !inHand;                      // Hit och Stand går alltid mitt i en runda
    btnStand.disabled = !inHand;
    btnDouble.disabled = !inHand || !canDouble;     // Double bara när servern tillåter det
    btnSplit.disabled = !inHand || !canSplit;       // Split bara när servern tillåter det
    btnLess.disabled = inHand || spots <= 1;        // antal händer ändras bara mellan rundorna
    btnMore.disabled = inHand || spots >= MAX_SPOTS;
}

// Stänger av alla knappar (medan vi väntar på servern), så man inte kan dubbelklicka
function lockButtons() {
    [btnDeal, btnHit, btnStand, btnDouble, btnSplit, btnLess, btnMore].forEach(b => b.disabled = true);
}

// Visar ett felmeddelande i rött
function showError(text) {
    message.textContent = text;         // texten
    message.className = 'message lose'; // röd färg
    updateButtons();                    // låt spelaren fortsätta där den var
}

// Skickar ett drag till servern och returnerar svaret
async function send(body) {
    const res = await fetch(BASE + 'api/blackjack.php', {     // anropa API:t
        method: 'POST',                                       // spel skickas alltid med POST
        headers: { 'Content-Type': 'application/json' },      // vi skickar JSON
        body: JSON.stringify(body)                            // t.ex. {"action":"hit"}
    });
    const data = await res.json();                            // svaret som ett JS-objekt
    if (!res.ok) throw new Error(data.error);                 // servern sa nej, t.ex. "Ogiltig insats."
    return data;
}

// Gör om ett resultat till text: +100, −100 eller ±0
function fmtNet(n) {
    if (n > 0) return '+' + n;
    if (n < 0) return '−' + (-n);
    return '±0';
}

// Grön, röd eller grå beroende på resultat
function colorOf(n) {
    return n > 0 ? 'win' : n < 0 ? 'lose' : 'push';
}


// ---- Korten på bordet ----

// Skapar ett kort. card = 0-51, eller null för baksidan (dealerns dolda kort)
function makeCard(card, animation) {
    const div = document.createElement('div');                 // nytt element
    div.className = 'card ' + animation;                       // 'deal' = glid in, 'flip' = vänd
    div.style.animationDelay = (step * CARD_DELAY) + 'ms';     // vänta på sin tur
    step++;                                                    // nästa kort väntar lite längre

    if (card === null) {                                       // dolt kort:
        div.classList.add('back');                             // visa baksidan
        return div;                                            // ingen text på baksidan
    }

    const rank = RANKS[card % 13];                             // t.ex. 'K'
    const suit = SUITS[Math.floor(card / 13)];                 // t.ex. '♥'
    if (suit === '♥' || suit === '♦') div.classList.add('red');   // hjärter och ruter är röda

    div.innerHTML = '<span>' + rank + suit + '</span>' +       // liten text i hörnet
                    '<span class="suit">' + suit + '</span>';  // stor symbol nere till höger
    return div;
}

// Lägger ett nytt kort sist i en rad
function addCard(row, card) {
    row.appendChild(makeCard(card, 'deal'));
}

// En plats på bordet: händerna och namnet ("Hand 1")
function makeSpotBox(name) {
    const box = document.createElement('div');
    box.className = 'bj-spot';
    box.innerHTML = '<div class="bj-spot-hands"></div>' +      // 1 hand, 2 efter split
                    '<span class="bj-spot-name"></span>';      // namnet (och resultatet efter rundan)
    box.querySelector('.bj-spot-name').textContent = name;
    return box;
}

// En tom hand: kort, summa och insats
function makeHandBox() {
    const box = document.createElement('div');
    box.className = 'bj-hand';
    box.innerHTML = '<div class="bj-cards"></div>' +           // korten
                    '<span class="bj-total"></span>' +         // summan
                    '<span class="bj-handbet"></span>';        // insatsen på handen
    return box;
}

// Händerna på plats s i serverns svar (1, eller 2 efter split)
function spotHands(data, s) {
    return data.hands.filter(h => h.spot === s);
}

// Plats s, och hand nummer k på den platsen
function spotBox(s) {
    return spotsEl.children[s];
}
function handBox(s, k) {
    return spotBox(s).querySelector('.bj-spot-hands').children[k];
}
function cardsOf(s, k) {
    return handBox(s, k).querySelector('.bj-cards');
}

// Ritar bordet utifrån serverns svar och returnerar hur länge animationerna tar
function showTable(data, newRound) {
    step = 0;                                                  // börja räkna korten från noll

    if (newRound) {                                            // ny runda: töm bordet, skapa platserna
        dealerCards.innerHTML = '';
        spotsEl.innerHTML = '';
        for (let s = 0; s < data.spots; s++) {
            spotsEl.appendChild(makeSpotBox('Hand ' + (s + 1)));
        }
    }
    spotsEl.classList.toggle('many', data.spots > 1);          // fler händer = mindre kort och namn syns

    for (let s = 0; s < data.spots; s++) {
        const wrap = spotBox(s).querySelector('.bj-spot-hands');   // platsens händer på bordet
        const count = spotHands(data, s).length;               // hur många händer servern har där

        if (!newRound && count > wrap.children.length) {       // split: flytta andra kortet till en ny hand
            wrap.appendChild(makeHandBox());
            const moved = cardsOf(s, 0).lastElementChild;      // andra kortet i första handen
            moved.classList.remove('deal');                    // ingen ny animation när det flyttas
            cardsOf(s, 1).appendChild(moved);
        }
        while (wrap.children.length < count) {                 // ny runda (eller sidan laddades om)
            wrap.appendChild(makeHandBox());
        }
    }

    if (newRound) {                                            // dela ut i samma ordning som servern:
        for (let s = 0; s < data.spots; s++) addCard(cardsOf(s, 0), spotHands(data, s)[0].cards[0]);   // ett kort per plats,
        addCard(dealerCards, data.dealer[0]);                  // dealern,
        for (let s = 0; s < data.spots; s++) addCard(cardsOf(s, 0), spotHands(data, s)[0].cards[1]);   // ett till per plats,
        addCard(dealerCards, data.done ? data.dealer[1] : null);   // dealerns dolda kort
    }

    // Nya kort i varje hand: allt som servern har men som inte syns än
    for (let s = 0; s < data.spots; s++) {
        spotHands(data, s).forEach((h, k) => {
            for (let j = cardsOf(s, k).children.length; j < h.cards.length; j++) {
                addCard(cardsOf(s, k), h.cards[j]);
            }
        });
    }

    // Rundan är slut: byt baksidan mot det riktiga kortet, med vänd-animation
    const back = dealerCards.querySelector('.back');           // finns det ett dolt kort?
    if (data.done && back) {
        back.replaceWith(makeCard(data.dealer[1], 'flip'));
    }

    // Dealerns nya kort (när dealern drar)
    for (let i = dealerCards.children.length; i < data.dealer.length; i++) {
        addCard(dealerCards, data.dealer[i]);
    }

    return step * CARD_DELAY + ANIM_TIME;                      // sista kortets väntetid + dess animation
}

// Visar summor och insatser, och markerar handen som spelas
function showHands(data) {
    dealerTotal.textContent = data.dealerTotal;                // dealerns synliga summa
    dealerTotal.className = 'bj-total show';

    const act = data.hands[data.active];                       // handen som spelas nu

    for (let s = 0; s < data.spots; s++) {
        spotHands(data, s).forEach((h, k) => {
            const box = handBox(s, k);
            const total = box.querySelector('.bj-total');
            total.textContent = h.total;                       // summan
            total.className = 'bj-total show';                 // neutral färg
            box.querySelector('.bj-handbet').textContent = 'Insats ' + h.bet;   // 200 om man dubblat
            box.classList.toggle('dim', !data.done && data.hands.length > 1 && h !== act);   // tona ner de som väntar
        });
        spotBox(s).classList.toggle('turn', !data.done && act.spot === s);   // guldigt namn = handen spelas
    }
}

// Text för en hands resultat
function handText(h, data) {
    if (h.result === 'blackjack') return 'Blackjack!';
    if (h.result === 'push') return 'Lika';
    if (h.result === 'bust') return 'Tjock';
    if (h.result === 'win') return data.dealerTotal > 21 ? 'Dealern tjock' : 'Vinst';
    return 'Förlust';
}

// Vilken hand som spelas, t.ex. "Hand 2: vad gör du?" eller "Hand 1 (split 2/2): vad gör du?"
function showTurn(data) {
    const act = data.hands[data.active];                       // handen som spelas nu
    const own = spotHands(data, act.spot);                     // platsens händer
    const name = data.spots > 1 ? 'Hand ' + (act.spot + 1) : 'Du';
    const part = own.length > 1 ? ' (split ' + (own.indexOf(act) + 1) + '/2)' : '';   // bara efter split
    message.textContent = name + part + ': vad gör du?';
    message.className = 'message';
}

// Visar vinst/förlust när rundan är slut
function showResult(data) {
    const nets = [];                                           // varje plats resultat
    for (let s = 0; s < data.spots; s++) {
        nets.push(spotHands(data, s).reduce((sum, h) => sum + h.net, 0));
    }
    const total = nets.reduce((sum, n) => sum + n, 0);         // hela rundans resultat

    for (let s = 0; s < data.spots; s++) {
        spotHands(data, s).forEach((h, k) => {                 // färga varje hands summa
            handBox(s, k).querySelector('.bj-total').classList.add(colorOf(h.net));
        });
        const label = spotBox(s).querySelector('.bj-spot-name');   // "Hand 1" under korten
        label.textContent = 'Hand ' + (s + 1) + ' ' + fmtNet(nets[s]);   // blir "Hand 1 +100"
        label.classList.add(colorOf(nets[s]));
    }

    result.textContent = total === 0 ? 'Lika' : fmtNet(total);   // totalen mitt på bordet
    result.className = 'bj-result show ' + colorOf(total);     // "poppar" upp

    if (data.hands.length === 1) {                             // en hand: förklarande text
        const h = data.hands[0];
        message.textContent = handText(h, data) + ' ' + fmtNet(h.net);
    } else {                                                   // flera: t.ex. "Hand 1: Vinst +100 · Hand 2: Lika ±0 / Tjock −100"
        const parts = [];
        for (let s = 0; s < data.spots; s++) {
            const texts = spotHands(data, s).map(h => handText(h, data) + ' ' + fmtNet(h.net));   // 1 eller 2 (split)
            parts.push('Hand ' + (s + 1) + ': ' + texts.join(' / '));
        }
        message.textContent = parts.join(' · ');
    }
    message.className = 'message ' + (total === 0 ? '' : colorOf(total));

    hands += data.spots;                                       // utdelade händer
    blackjacks += data.hands.filter(h => h.result === 'blackjack').length;   // räkna blackjacks
    const pct = (100 * blackjacks / hands).toFixed(1).replace('.', ',');     // andel i procent, svenskt komma
    stats.textContent = 'Händer: ' + hands + ' | Blackjack: ' + blackjacks + ' (' + pct + ' %, teori 4,83 %)';

    for (let s = 0; s < data.spots; s++) {                     // live stats: en omgång per plats,
        const bet = spotHands(data, s).reduce((sum, h) => sum + h.bet, 0);   // samma som i databasen
        live.add(bet, nets[s]);
    }
    showBalance(data.balance);                                 // nytt saldo i menyn (js/app.js)
}


// ---- Spelet ----

// Körs när man trycker på Spela, Hit, Stand, Double eller Split
async function play(body) {
    const newRound = body.action === 'deal';                   // är det en ny runda?

    if (newRound && !(body.bet >= 1)) {                        // tom eller för liten insats
        showError('Ogiltig insats.');
        return;
    }

    lockButtons();                                             // inga dubbelklick
    message.textContent = '...';                               // visa att vi väntar
    message.className = 'message';

    let data;
    try {
        data = await send(body);                               // servern drar korten och räknar
    } catch (e) {
        // TypeError = servern svarade inte alls. Annars: serverns fel, t.ex. "Du har inte tillräckligt med saldo."
        showError(e instanceof TypeError ? 'Kunde inte nå servern. Kör sajten med: php -S localhost:8000' : e.message);
        return;
    }

    if (newRound) {                                            // ny runda: göm förra rundans resultat
        dealerTotal.className = 'bj-total';
        result.className = 'bj-result';
    }

    const wait = showTable(data, newRound);                    // starta animationerna

    setTimeout(() => {                                         // vänta tills korten ligger på bordet
        showHands(data);                                       // summor och insatser
        inHand = !data.done;                                   // pågår rundan fortfarande?
        canDouble = data.canDouble;                            // vad får man göra nu?
        canSplit = data.canSplit;

        if (data.done) {
            showResult(data);                                  // vinst eller förlust
        } else {
            showTurn(data);                                    // vilken hand spelas?
        }

        updateButtons();                                       // rätt knappar igen
    }, wait);
}

// Om sidan laddas om mitt i en runda: hämta den från servern och fortsätt
async function resume() {
    try {
        const data = await send({ action: 'state' });          // finns det en pågående runda?
        if (!data.hands) return;                               // nej: gör inget

        betInput.value = data.bet;                             // visa insatsen
        spots = data.spots;                                    // och antal händer
        spotsText.textContent = spots;
        showTable(data, true);                                 // rita korten
        showHands(data);                                       // summorna
        showTurn(data);                                        // vilken hand spelas
        inHand = true;                                         // rundan pågår
        canDouble = data.canDouble;
        canSplit = data.canSplit;
        setSpots(spots);                                       // totalen och knapparna
    } catch (e) {
        // servern svarar inte: felet syns när man trycker på en knapp
    }
}

setSpots(1);                                                   // börja med 1 hand
resume();                                                      // körs en gång när sidan öppnas
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
