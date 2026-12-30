// Fotoğraf gelene kadar kullanılan tekne çizimleri. Alan 600x270, su hattı y=250.
const Cizim = (() => {
  const D = '#0b3f49', W = '#fffaf6', S = '#e3d3ca';
  const cam = (x, y, w, h, n, g = 6) => Array.from({ length: n }, (_, i) => `<rect x="${x + i * (w + g)}" y="${y}" width="${w}" height="${h}" rx="3"/>`).join('');
  const T = {
    motoryat: { isik: [140, 78, 505, 172], ust: [205, 104], bas: [480, 180], ciz: `
      <path d="M185 82h140q14 0 20 9H178z" fill="${W}"/><path d="M200 91l-14 42M318 91l22 42" stroke="${S}" stroke-width="5"/>
      <path d="M252 82l8-30h10l4 30z" fill="${S}"/><path d="M240 54h44" stroke="${W}" stroke-width="5" stroke-linecap="round"/>
      <path d="M150 134l8-20h178q28 6 42 20z" fill="${W}"/><path d="M330 114l22-14 6 2-10 18z" fill="#7fb9bd"/>
      <path d="M98 190l22-50q4-8 16-8h232q44 10 92 54z" fill="${W}"/><path d="M98 190l5-11h345l12 7z" fill="${S}"/>
      <path d="M140 172l10-26h206q32 6 58 26z" fill="${D}"/><path d="M150 146h60l-16 26h-54zM250 146h30l-16 26h-30z" fill="#2f7580"/>
      <path d="M34 190l24 52q4 10 18 10h400q62-20 104-76-70 12-150 12z" fill="${W}"/>
      <path d="M50 226l8 16q4 10 18 10h400q36-12 62-36-50 12-120 12z" fill="${S}"/>
      <path d="M180 204h220q-8 12-22 12H186q-10 0-6-12z" fill="${D}"/><path d="M44 212h110" stroke="#ff5a3c" stroke-width="4"/>
      <path d="M440 184v-14M475 182v-14M510 180v-14M545 178v-12M425 170q70 0 128-5M50 190v-16M80 190v-16M44 174h58" stroke="#9fb4b4" stroke-width="2.5" fill="none"/>` },
    gulet: { isik: [120, 128, 520, 150], ust: [130, 172], bas: [470, 178], ciz: `
      <path d="M225 190V22M385 190V44" stroke="#5e2f1d" stroke-width="8" stroke-linecap="round"/>
      <path d="M225 26L70 184M225 26L385 48M385 48L590 150M225 60L170 190M385 76L450 186" stroke="#4b6a6c" stroke-width="1.6" fill="none"/>
      <path d="M96 152h124l6 8H92z" fill="${W}"/><path d="M98 160v30M150 160v30" stroke="${S}" stroke-width="4"/>
      <path d="M232 138q70-14 130 0v9H232z" fill="${W}"/><path d="M232 147h134" stroke="#5e2f1d" stroke-width="5"/>
      <path d="M190 194l8-28h170l14 28z" fill="#b86a42"/><g fill="${D}">${cam(208, 173, 24, 12, 5)}</g>
      <path d="M556 172l42-24" stroke="#5e2f1d" stroke-width="7" stroke-linecap="round"/>
      <path d="M44 178q8 58 66 74h342q74-18 122-90-66 32-172 32H132q-50 0-88-16z" fill="#9a5233"/>
      <path d="M62 218q16 26 48 34h342q42-10 78-40-60 18-140 18H140q-50 0-78-12z" fill="#6f3520"/>
      <path d="M46 184q40 16 88 16h270q104 0 164-28" stroke="#f0c9a4" stroke-width="4" fill="none"/>
      <g fill="#f0c9a4">${[190, 240, 290, 340, 390].map(x => `<circle cx="${x}" cy="216" r="5"/>`).join('')}</g>` },
    davet: { isik: [62, 66, 440, 74], ust: [150, 104], bas: [475, 144], ciz: `
      <path d="M62 104V66M440 104V74" stroke="${S}" stroke-width="4"/>
      <path d="M340 104l8-32h62l26 32z" fill="${W}"/><path d="M356 96l5-16h44l14 16z" fill="${D}"/>
      <path d="M52 150v-46h390q24 14 36 46z" fill="${W}"/><path d="M52 142h422l4 8H52z" fill="${S}"/>
      <g fill="${D}">${cam(66, 113, 38, 26, 8)}<path d="M418 113h18q12 10 20 26h-38z"/></g>
      <path d="M44 196v-46h450q26 14 42 46z" fill="${W}"/><path d="M44 188h486l6 8H44z" fill="${S}"/>
      <g fill="${D}">${cam(58, 158, 46, 27, 8)}<path d="M474 158h20q14 10 22 27h-42z"/></g>
      <g fill="#ffd2a8">${cam(110, 158, 46, 27, 2, 110)}${cam(110, 113, 38, 26, 2, 94)}</g>
      <path d="M24 196l16 46q4 10 16 10h440q56-14 88-60-20 4-50 4z" fill="#0f6470"/>
      <path d="M32 220l8 22q4 10 16 10h440q30-8 54-28z" fill="#0a4650"/><path d="M27 204h540" stroke="#ff5a3c" stroke-width="4"/>
      <path d="M52 90h286M80 104V90M120 104V90M160 104V90M200 104V90M240 104V90M280 104V90M320 104V90" stroke="#9fb4b4" stroke-width="2.5"/>` },
    katamaran: { isik: [110, 142, 500, 178], ust: [120, 172], bas: [480, 190], ciz: `
      <path d="M312 12q90 70 214 176H330z" fill="#ffe1d3"/><path d="M296 8q-116 70-176 132h176z" fill="${W}"/>
      <path d="M296 60q-60 30-116 34M296 100q-90 20-148 18" stroke="${S}" stroke-width="2.5" fill="none"/>
      <path d="M304 190V6" stroke="#48686b" stroke-width="7" stroke-linecap="round"/><path d="M304 146H112" stroke="#48686b" stroke-width="6" stroke-linecap="round"/>
      <path d="M112 160h110l8 8H106z" fill="${S}"/><path d="M118 168v32" stroke="${S}" stroke-width="4"/>
      <path d="M170 204l14-40q3-8 14-8h150q48 8 84 46z" fill="${W}"/><path d="M200 188l9-20h136q30 6 48 20z" fill="${D}"/>
      <path d="M56 200l18 40q4 10 16 10h400q46-12 78-54z" fill="${W}"/><path d="M66 224l8 16q4 10 16 10h400q24-6 44-22z" fill="${S}"/>
      <path d="M170 236q130-20 260 0v14H170z" fill="${D}"/><path d="M200 212h180" stroke="#0f6470" stroke-width="8" stroke-linecap="round"/>` }
  };
  const ip = ([a, b, c, d], sark, n, f) => {           // iki nokta arasında sarkan süs
    const my = (b + d) / 2 + sark * 2, q = t => [(1 - t) * a + t * c, (1 - t) ** 2 * b + 2 * t * (1 - t) * my + t * t * d];
    return `<path d="M${a} ${b}Q${(a + c) / 2} ${my} ${c} ${d}" fill="none" stroke="#0b3f49" stroke-width="1.5"/>` +
      Array.from({ length: n }, (_, i) => f(...q((i + .5) / n), i)).join('');
  };
  const ampul = (x, y) => `<circle cx="${x}" cy="${y + 3}" r="9" fill="#fff0b8" opacity=".45"/><circle cx="${x}" cy="${y + 3}" r="4" fill="#fff6d2"/>`;
  const R = ['#ff5a3c', '#fffaf6', '#ffc2ae', '#0f6470'];
  const balon = (x, y) => [[-26, -44], [0, -62], [25, -46], [-12, -28], [14, -26]].map(([a, b], i) =>
    `<path d="M${x} ${y}Q${x + a / 2} ${y + b / 2} ${x + a} ${y + b + 14}" stroke="#48686b" fill="none"/><ellipse cx="${x + a}" cy="${y + b}" rx="13" ry="16" fill="${R[i % 4]}"/><ellipse cx="${x + a - 4}" cy="${y + b - 6}" rx="3" ry="5" fill="#fff" opacity=".6"/>`).join('');
  const kalp = (x, y, s) => `<path transform="translate(${x} ${y}) scale(${s})" d="M0 0C-30-22-26-48-10-48-4-48 0-42 0-38 0-42 4-48 10-48 26-48 30-22 0 0Z"`;
  const cicek = (x, y, i) => `<circle cx="${x}" cy="${y}" r="${7 + i % 3}" fill="${['#ff5a3c', '#ffc2ae', '#fffaf6'][i % 3]}"/><circle cx="${x + 2}" cy="${y + 1}" r="2.5" fill="#b93620" opacity=".5"/>`;
  const S2 = {
    teklif: t => ip(t.isik, 6, 17, ampul) + kalp(t.bas[0], t.bas[1], 1.5) + ` fill="#ff5a3c" stroke="#fff0b8" stroke-width="4"/>` + kalp(t.ust[0], t.ust[1] - 4, .5) + ` fill="#ff5a3c"/>`,
    dogum: t => ip(t.isik, 8, 16, (x, y, i) => `<path d="M${x - 9} ${y}h18l-9 17z" fill="${R[i % 4]}"/>`) + balon(...t.ust) + balon(...t.bas),
    dugun: t => ip(t.isik, 10, 26, cicek) + `<path d="M${t.bas[0] - 28} ${t.bas[1]}v-40q28-44 56 0v40" fill="none" stroke="#fffaf6" stroke-width="5"/>` +
      Array.from({ length: 11 }, (_, i) => { const a = Math.PI * (1 + i / 10); return cicek(t.bas[0] + 28 * Math.cos(a), t.bas[1] - 38 + 25 * Math.sin(a), i) }).join(''),
    kurumsal: t => ip(t.isik, 2, 9, (x, y, i) => `<path d="M${x - 11} ${y}h22v20l-11-6-11 6z" fill="${i % 2 ? '#fffaf6' : '#0f6470'}"/>`) + `<path d="M${t.bas[0]} ${t.bas[1]}v-62" stroke="#48686b" stroke-width="3"/><path d="M${t.bas[0]} ${t.bas[1] - 62}q20-9 46 0v27q-26-8-46 0z" fill="#ff5a3c"/>`,
    yemek: t => ip(t.isik, 5, 9, (x, y, i) => `<path d="M${x} ${y}v7" stroke="#0b3f49"/><ellipse cx="${x}" cy="${y + 17}" rx="10" ry="11" fill="${i % 2 ? '#ffb48f' : '#fff0b8'}"/>`) +
      `<path d="M${t.bas[0] - 28} ${t.bas[1] - 19}h56l5 13h-66z" fill="#fffaf6"/><path d="M${t.bas[0]} ${t.bas[1] - 6}v8" stroke="#48686b" stroke-width="4"/>` + [-16, 0, 16].map(d => `<path d="M${t.bas[0] + d} ${t.bas[1] - 19}v-9" stroke="#ff5a3c" stroke-width="3"/><circle cx="${t.bas[0] + d}" cy="${t.bas[1] - 32}" r="4" fill="#fff0b8"/>`).join('')
  };
  const tekne = (tur, org) => T[tur].ciz + (org ? S2[org](T[tur]) : '');
  let no = 0;
  const sahne = (tur, org, ad) => { const k = 's' + no++; return `<svg viewBox="0 -50 600 370" preserveAspectRatio="xMidYMid slice" role="img" aria-label="${ad}">
    <defs><linearGradient id="${k}g" x2="0" y2="1"><stop stop-color="#ffe6da"/><stop offset="1" stop-color="#ffab8e"/></linearGradient><linearGradient id="${k}d" x2="0" y2="1"><stop stop-color="#17808a"/><stop offset="1" stop-color="#0a4853"/></linearGradient></defs>
    <path d="M-200-50h1000v300H-200z" fill="url(#${k}g)"/><circle cx="470" cy="160" r="54" fill="#fff4e6"/>
    <path d="M-200 240q120-60 220-34t170-10 180 20 230-24 200 48z" fill="#e58f7b" opacity=".55"/><path d="M-200 236h1000v90H-200z" fill="url(#${k}d)"/>
    ${tekne(tur, org)}<path d="M-200 256q25-10 50 0t50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0 50 0v80H-200z" fill="#0d5661"/>
    <path d="M120 276h150M300 288h190M60 302h110M400 272h70" stroke="#ffc2ae" stroke-width="3" stroke-linecap="round" opacity=".5"/></svg>` };
  return { tekne, sahne };
})();
