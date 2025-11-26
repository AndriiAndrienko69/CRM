const express = require('express');
const fs = require('fs');
const path = require('path');
const chokidar = require('chokidar');

const app = express();
const PORT = process.env.PORT || 3000;

const APIS_FOLDER = process.env.API_SOURCE_FOLDER
  ? path.resolve(__dirname, process.env.API_SOURCE_FOLDER)
  : path.join(__dirname, 'apis');
const SITES_FOLDER = path.join(__dirname, 'sites');
const CONFIG_PATH = path.join(__dirname, 'crm-config.json');
const ASSETS_DIR = path.join(__dirname, 'assets');

const defaultConfig = {
  lastApi: null,
  targetName: 'api.php',
  backup: false,
  autoApply: false,
  enableHiddenInputsUpdate: true,
  hiddenInputs: [
    { name: 'category', value: 'potency' },
    { name: '_sub_id_2', value: '{sub_id_2}' },
    { name: '_subid', value: '{subid}' }
  ],
  // Поля за замовчуванням для leadbit.php
  leadbit: {
    category: 'blood_pressure',
    country_code: 'HU',
    user_country: 'HU',
    offer_name: 'Herzena',
    flow_hash: 'NwlS'
  },
  // Поля за замовчуванням для everad_create_update.php
  everad: {
    category: 'potency',
    user_country: 'RO',
    offer_name: 'Viarex',
    country_code: 'RO',
    campaign_id: '1233243'
  },
  // Поля за замовчуванням для rocketprofit_create_update.php
  rocketprofit: {
    campaign_id: '565376',
    category: 'blood_pressure',
    user_country: 'PL',
    offer_name: 'Alvarix',
    country_code: 'PL'
  },
  // Поля за замовчуванням для lemonad.php (заміна констант у файлі api.php)
  lemonad: {
    offer_id: '0d6130cd-306c-4590549d8c',
    cost: 280,
    // Дефолтні значення прихованих інпутів для lemonad
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для terraleads_create_update.php
  terraleads: {
    offer_id: '7731',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для kma_create_update.php
  kma: {
    channel: 'vNPcXB',
    user_country: 'BG',
    offer_name: 'Power Pulse XXL',
    category: 'prostate'
  },
  // Поля за замовчуванням для adcombo.php
  adcombo: {
    offer_id: '39968',
    flow_id: '411628',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для adbrt.php
  adbrt: {
    offer_id: '1000',
    goal_id: '1',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для drcash.php
  drcash: {
    stream_code: 'kltd2w',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для cpaomni.php
  cpaomni: {
    default_product_id: 170,
    special_price: 30,
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для alphateam.php
  alphateam: {
    flow_id: 'a-1339552990',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для m1.php
  m1: {
    product_id: '2805',
    user_country: 'BG',
    offer_name: 'Power Pulse XXL',
    category: 'prostate'
  },
  // Поля за замовчуванням для nutraleads.php
  nutraleads: {
    url: '',          // якщо вказано — використовуємо повне посилання для $urls
    // значення для прихованих інпутів
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для cashfactories.php
  cashfactories: {
    url: '',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для trafficlight.php
  trafficlight: {
    oid: 'YOUR_OFFER_ID_OR_UUID_HERE',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для shakespro.php
  shakespro: {
    offer_id: '19024',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для enso_create_update.php
  enso: {
    url: '',          // якщо вказано — використовуємо повне посилання для $urls
    // значення для прихованих інпутів
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  },
  // Поля за замовчуванням для inb.php
  inb: {
    oid: 'YOUR_OFFER_ID_OR_UUID_HERE',
    user_country: 'HU',
    offer_name: 'Urosaf',
    category: 'prostate'
  }
};

function readConfig() {
  try {
    if (fs.existsSync(CONFIG_PATH)) {
      const raw = fs.readFileSync(CONFIG_PATH, 'utf8');
      const parsed = JSON.parse(raw);
      return { ...defaultConfig, ...parsed };
    }
  } catch (e) {
    console.error('Помилка читання конфіга:', e.message);
  }
  return { ...defaultConfig };
}

function writeConfig(cfg) {
  try {
    fs.writeFileSync(CONFIG_PATH, JSON.stringify(cfg, null, 2), 'utf8');
  } catch (e) {
    console.error('Помилка запису конфіга:', e.message);
  }
}

app.use(express.json());
app.use(express.static('public'));
// Рекурсивне копіювання директорії (перезапис файлів)
function copyDirSync(src, dest) {
  if (!fs.existsSync(src)) return;
  if (!fs.existsSync(dest)) fs.mkdirSync(dest, { recursive: true });
  const entries = fs.readdirSync(src, { withFileTypes: true });
  for (const entry of entries) {
    const s = path.join(src, entry.name);
    const d = path.join(dest, entry.name);
    if (entry.isDirectory()) {
      copyDirSync(s, d);
    } else if (entry.isFile()) {
      fs.copyFileSync(s, d);
    }
  }
}


// Допоміжна: встановити lang у <html> на основі коду
function setHtmlLangInFile(filePath, langCode) {
  if (!langCode || !fs.existsSync(filePath)) return;
  try {
    let html = fs.readFileSync(filePath, 'utf8');
    // Знайти тег <html ...>
    const htmlTagRe = /<html\b[^>]*>/i;
    if (!htmlTagRe.test(html)) return; // нічого не робимо, якщо тега немає

    html = html.replace(htmlTagRe, (tag) => {
      // Вже є lang? — замінити
      if (/\blang\s*=\s*["'][^"']*["']/i.test(tag)) {
        return tag.replace(/(\blang\s*=\s*["'])[^"]*(["'])/i, `$1${langCode}$2`);
      }
      // Немає lang — додати перед закриваючим '>'
      return tag.replace(/>$/, ` lang="${langCode}">`);
    });

    fs.writeFileSync(filePath, html, 'utf8');
  } catch (_) {
    // ігноруємо помилки для окремих файлів
  }
}

// Допоміжна: вставити лінки/скрипти перед </head> (без дублікатів)
function insertHeadAssets(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');

    // Прибрати попередній CRM-блок, якщо був
    content = content.replace(/<!--\s*CRM-HEAD-ASSETS\s*START\s*-->[\s\S]*?<!--\s*CRM-HEAD-ASSETS\s*END\s*-->/gi, '');

    // Видалити вже наявні ті самі підключення (щоб не дублювати)
    const reLink = /<link[^>]+href\s*=\s*["'][^"']*intlTelInput\.css["'][^>]*>/gi;
    const reClarity = /<script[^>]+src\s*=\s*["']https:\/\/cdn\.tear1\.media\/clarity\.js["'][^>]*>\s*<\/script>/gi;
    const reIndexPixel = /<script[^>]+src\s*=\s*["']https:\/\/cdn\.tear1\.media\/indexPixel\.js["'][^>]*>\s*<\/script>/gi;
    content = content.replace(reLink, '').replace(reClarity, '').replace(reIndexPixel, '');

    const headCloseRe = /<\/head>/i;
    if (!headCloseRe.test(content)) return; // немає куди вставити

  const block = `\n<!-- CRM-HEAD-ASSETS START -->\n<link rel="stylesheet" href="./css/intlTelInput.css">\n<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window, document, "clarity", "script", "sqmau99wo4");\nconst landingId = "{landing_id}";\nconst offerId = "{offer_id}";\nconst buyer = "{sub_id_2}";\nconst country = "{country}";\nlandingId && clarity("set", "landing_id", landingId);\nofferId && clarity("set", "offer", offerId);\nbuyer && clarity("set", "buyer", buyer);\ncountry && clarity("set", "country", country);<\/script>\n<script src="https://cdn.tear1.media/indexPixel.js" defer><\/script>\n<!-- CRM-HEAD-ASSETS END -->\n`;

    content = content.replace(headCloseRe, block + '</head>');
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки для окремих файлів
  }
}

// Допоміжна: вставити блок перед </body> (кнопка, попап, скрипти), без дублікатів
function insertBodyAssets(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');

    // Прибрати попередній CRM-блок, якщо був
    content = content.replace(/<!--\s*CRM-BODY-ASSETS\s*START\s*-->[\s\S]*?<!--\s*CRM-BODY-ASSETS\s*END\s*-->/gi, '');

    // Прибрати можливі дублікати тих самих зовнішніх скриптів
    const rePopapu = /<script[^>]+src\s*=\s*["'](?:\.\/)?js\/popapu\.js["'][^>]*>\s*<\/script>/gi;
    const reSalesWidget = /<script[^>]+src\s*=\s*["']https:\/\/cdn\.jsdelivr\.net\/gh\/AndriiAndrienko69\/corporate-script@main\/cdn\/sales-widget\.js["'][^>]*>\s*<\/script>/gi;
    const reMask = /<script[^>]+src\s*=\s*["']https:\/\/cdnjs\.cloudflare\.com\/ajax\/libs\/inputmask\/5\.0\.8\/inputmask\.min\.js["'][^>]*>\s*<\/script>/gi;
    const reIntlMin = /<script[^>]+src\s*=\s*["'](?:\.\/)?js\/intlTelInput\.min\.js["'][^>]*>\s*<\/script>/gi;
    const reUtils = /<script[^>]+src\s*=\s*["'](?:\.\/)?js\/utils\.js["'][^>]*>\s*<\/script>/gi;
    const reIntl = /<script[^>]+src\s*=\s*["'](?:\.\/)?js\/intlTelInput\.js["'][^>]*>\s*<\/script>/gi;
    content = content.replace(rePopapu, '').replace(reSalesWidget, '').replace(reMask, '').replace(reIntlMin, '').replace(reUtils, '').replace(reIntl, '');

    const bodyCloseRe = /<\/body>/i;
    if (!bodyCloseRe.test(content)) return; // нема куди вставляти

    const block = `\n<!-- CRM-BODY-ASSETS START -->\n<script src="https://cdn.jsdelivr.net/gh/AndriiAndrienko69/corporate-script@main/cdn/smart-orderbar.js"></script>\n<script src="https://cdn.jsdelivr.net/gh/AndriiAndrienko69/corporate-script@main/cdn/sales-widget.js"></script>\n\n</script>\n\n<script src="https://cdnjs.cloudflare.com/ajax/libs/inputmask/5.0.8/inputmask.min.js"></script>\n\n<!-- Потім intl-tel-input -->\n<script src="./js/intlTelInput.min.js"></script>\n<script src="./js/utils.js"></script>\n<!-- цей файл треба переносити в папку з сайтом -->\n<script src="./js/intlTelInput.js"></script>\n<script>\n  window.history.pushState(null, null, window.location.href);\n  window.addEventListener('popstate', function () {\n     window.location.reload();\n  });\n</script>\n<!-- CRM-BODY-ASSETS END -->\n`;

    content = content.replace(bodyCloseRe, block + '</body>');
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки для окремих файлів
  }
}

// Допоміжна: вставити маркер перед останньою формою, якщо його ще немає
function insertGoToFormMarker(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    // Якщо вже є повністю ідентичний блок-маркер — нічого не робимо
    const marker = '\n<div class="scrollToForm" id="scrollToForm" style="height: 1px;"></div>\n';
    if (content.indexOf(marker) !== -1) return;

    // Знайти останню форму, у якій присутній <input type="tel">
    const reFormBlock = /<form\b[^>]*>[\s\S]*?<\/form>/gi;
    let m;
    let insertIndex = -1;
    while ((m = reFormBlock.exec(content)) !== null) {
      const formHtml = m[0];
      // Чи є в цій формі поле type="tel"?
      if (/\b<input[^>]*\btype\s*=\s*["']?tel\b/i.test(formHtml)) {
        insertIndex = m.index; // позиція відкриваючого <form>
      }
    }
    if (insertIndex < 0) return; // немає форм із tel — не вставляємо

    content = content.slice(0, insertIndex) + marker + content.slice(insertIndex);
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення констант OFFER_ID та COST у скопійованому lemonad api.php
function updateLemonadConstants(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const offerId = (opts && opts.offer_id) ? String(opts.offer_id) : null;
    const costNum = (opts && opts.cost) != null ? parseInt(opts.cost, 10) : null;
    if (offerId) {
      content = content.replace(/const\s+OFFER_ID\s*=\s*['"][^'"]*['"]\s*;/, `const OFFER_ID = '${offerId}';`);
    }
    if (!Number.isNaN(costNum) && costNum != null) {
      content = content.replace(/const\s+COST\s*=\s*\d+\s*;/, `const COST = ${costNum};`);
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення каналу у скопійованому kma_create_update.php
function updateKmaChannel(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const channel = (opts && opts.channel) ? String(opts.channel) : null;
    if (!channel) return;
    // Підтримуємо одинарні/подвійні лапки та будь-яку кількість пробілів
    content = content.replace(
      /define\(\s*['\"]KMA_CHANNEL['\"]\s*,\s*['\"][^'\"]*['\"]\s*\);/,
      `define('KMA_CHANNEL',      '${channel}');`
    );
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення offer_id у скопійованому terraleads_create_update.php
function updateTerraleadsOfferId(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const offerId = (opts && opts.offer_id) ? String(opts.offer_id) : null;
    if (!offerId) return;

    // Замінюємо offer_id у масивах payload
    content = content.replace(/'offer_id'\s*=>\s*'[^']*'/g, `'offer_id' => '${offerId}'`);

    // Замінюємо offer_id у конфігурації класу CApiConnector
    content = content.replace(/'offer_id'\s*=>\s*'[^']*'/g, `'offer_id' => '${offerId}'`);

    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення констант у скопійованому adcombo.php
function updateAdcomboConstants(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const offerId = (opts && opts.offer_id) ? String(opts.offer_id) : null;
    const flowId = (opts && opts.flow_id) ? String(opts.flow_id) : null;
    if (offerId) {
      content = content.replace(/const\s+OFFER_ID\s*=\s*\d+\s*;/, `const OFFER_ID = ${offerId};`);
    }
    if (flowId) {
      content = content.replace(/const\s+FLOW_ID\s*=\s*\d+\s*;/, `const FLOW_ID = ${flowId};`);
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення констант у скопійованому adbrt.php (OFFER_ID, GOAL_ID)
function updateAdbrtConstants(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const offerId = (opts && opts.offer_id) ? String(opts.offer_id) : null;
    const goalId = (opts && opts.goal_id) ? String(opts.goal_id) : null;
    const renderValue = (val) => (/^\d+$/.test(val) ? val : `'${val}'`);
    if (offerId) {
      content = content.replace(/const\s+OFFER_ID\s*=\s*[^;]*;/, `const OFFER_ID = ${renderValue(offerId)};`);
    }
    if (goalId) {
      content = content.replace(/const\s+GOAL_ID\s*=\s*[^;]*;/, `const GOAL_ID = ${renderValue(goalId)};`);
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення константи/змінної $DRCASH_STREAM_CODE у скопійованому drcash.php
function updateDrCashStreamCode(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const streamCode = (opts && opts.stream_code) ? String(opts.stream_code) : null;
    if (!streamCode) return;
    // Підтримуємо одинарні/подвійні лапки та будь-яку кількість пробілів
    content = content.replace(/\$DRCASH_STREAM_CODE\s*=\s*['"][^'"]*['"]\s*;/, `$DRCASH_STREAM_CODE = '${streamCode}';`);
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення констант DEFAULT_PRODUCT_ID та SPECIAL_PRICE у cpaomni.php
function updateCpaOmniConstants(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const defProd = (opts && opts.default_product_id != null) ? String(opts.default_product_id).trim() : null;
    const specPrice = (opts && opts.special_price != null) ? String(opts.special_price).trim() : null;
    if (defProd) {
      if (/const\s+DEFAULT_PRODUCT_ID\s*=\s*\d+\s*;/.test(content)) {
        content = content.replace(/const\s+DEFAULT_PRODUCT_ID\s*=\s*\d+\s*;/, `const DEFAULT_PRODUCT_ID = ${defProd};`);
      } else {
        content = `const DEFAULT_PRODUCT_ID = ${defProd};\n` + content;
      }
    }
    if (specPrice) {
      if (/const\s+SPECIAL_PRICE\s*=\s*\d+\s*;/.test(content)) {
        content = content.replace(/const\s+SPECIAL_PRICE\s*=\s*\d+\s*;/, `const SPECIAL_PRICE = ${specPrice};`);
      } else {
        content = `const SPECIAL_PRICE = ${specPrice};\n` + content;
      }
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки
  }
}

// Оновлення константи FLOW_ID у скопійованому alphateam.php
function updateAlphaTeamFlowId(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const flowId = (opts && opts.flow_id) ? String(opts.flow_id) : null;
    if (!flowId) return;
    // підтримуємо будь-які лапки та пробіли
    content = content.replace(
      /const\s+FLOW_ID\s*=\s*['\"][^'\"]*['\"]\s*;/,
      `const FLOW_ID = '${flowId}';`
    );
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення product_id у скопійованому m1.php (константа M1_PRODUCT_ID)
function updateM1ProductId(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const productId = (opts && opts.product_id != null) ? String(opts.product_id) : null;
    if (!productId) return;
    content = content.replace(/const\s+M1_PRODUCT_ID\s*=\s*\d+\s*;/, `const M1_PRODUCT_ID = ${productId};`);
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення URL-ів у скопійованому nutraleads.php: замінюємо весь масив $urls одним посиланням
function updateNutraleadsUrls(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const fullUrl = (opts && typeof opts.url === 'string' && opts.url.trim().length) ? opts.url.trim() : null;
    const id = (opts && opts.id != null && String(opts.id).length) ? String(opts.id) : null;
    const offer = (opts && opts.offer != null && String(opts.offer).length) ? String(opts.offer) : null;
    const flow = (opts && opts.flow != null && String(opts.flow).length) ? String(opts.flow) : null;

    if (fullUrl) {
      const safeUrl = fullUrl.replace(/"/g, '\\"');
      const urlsBlockRe = /\$urls\s*=\s*\[[\s\S]*?\];/m;
      if (urlsBlockRe.test(content)) {
        content = content.replace(urlsBlockRe, `$urls = [\n    "${safeUrl}",\n];`);
      } else {
        // Якщо блок не знайдено, спробуємо підставити REPLACE_* як запасний варіант не змінюючи структуру
        content = content.replace(/REPLACE_ID/g, '').replace(/REPLACE_OFFER/g, '').replace(/REPLACE_FLOW/g, '');
      }
    }

    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення URL у скопійованому enso_create_update.php
function updateEnsoUrls(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const fullUrl = (opts && typeof opts.url === 'string' && opts.url.trim().length) ? opts.url.trim() : null;

    if (fullUrl) {
      const safeUrl = fullUrl.replace(/"/g, '\\"');
      const urlsBlockRe = /\$urls\s*=\s*\[[\s\S]*?\];/m;
      if (urlsBlockRe.test(content)) {
        content = content.replace(urlsBlockRe, `$urls = [\n    "${safeUrl}",\n];`);
      } else {
        // Якщо блок не знайдено, спробуємо підставити REPLACE_* як запасний варіант
        content = content.replace(/REPLACE_URL/g, safeUrl);
      }
    }

    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення URL у скопійованому cashfactories.php: як у Nutraleads/Enso — перезаписуємо увесь масив $urls
function updateCashfactoriesUrls(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const fullUrl = (opts && typeof opts.url === 'string' && opts.url.trim().length) ? opts.url.trim() : null;

    if (fullUrl) {
      const safeUrl = fullUrl.replace(/"/g, '\\"');
      const urlsBlockRe = /\$urls\s*=\s*\[[\s\S]*?\];/m;
      if (urlsBlockRe.test(content)) {
        content = content.replace(urlsBlockRe, `$urls = [\n    "${safeUrl}",\n];`);
      } else {
        // fallback: якщо не знайшли блок — прибираємо плейсхолдери
        content = content.replace(/REPLACE_ID/g, '').replace(/REPLACE_OFFER/g, '').replace(/REPLACE_FLOW/g, '');
      }
    }

    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення констант у скопійованому inb.php
function updateInbConstants(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const oid = (opts && opts.oid) ? String(opts.oid) : 'YOUR_OFFER_ID_OR_UUID_HERE';

    if (oid) {
      content = content.replace(/const\s+INB_OID\s*=\s*['"][^'"]*['"]\s*;/, `const INB_OID = '${oid}';`);
    }

    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення констант у скопійованому trafficlight.php
function updateTrafficlightOid(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const oid = (opts && opts.oid) ? String(opts.oid) : 'YOUR_OFFER_ID_OR_UUID_HERE';
    if (oid) {
      content = content.replace(/const\s+TL_OID\s*=\s*['"][^'"]*['"]\s*;/, `const TL_OID = '${oid}';`);
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Оновлення константи OFFER_ID у скопійованому shakespro.php
function updateShakesproOfferId(filePath, opts) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const offerId = (opts && opts.offer_id) ? String(opts.offer_id) : null;
    if (!offerId) return;
    // Підтримуємо будь-які лапки та пробіли навколо знака '='
    content = content.replace(
      /const\s+OFFER_ID\s*=\s*['"][^'"]*['"]\s*;/,
      `const OFFER_ID       = '${offerId}';`
    );
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ігноруємо помилки окремих файлів
  }
}

// Список API (файлів .php у APIS_FOLDER)
app.get('/api/apis', (req, res) => {
  fs.readdir(APIS_FOLDER, (err, files) => {
    if (err) return res.status(500).json({ error: 'Не вдалося отримати список API' });
    const apis = files.filter(name => name.endsWith('.php'));
    res.json(apis);
  });
});

// Сумісність: старий маршрут, який теж читає з папки apis/
app.get('/api/offers', (req, res) => {
  fs.readdir(APIS_FOLDER, (err, files) => {
    if (err) return res.status(500).json({ error: 'Не вдалося отримати список оферів' });
    const offers = files.filter(name => name.endsWith('.php'));
    res.json(offers);
  });
});

// Список сайтів (теки в /sites)
app.get('/api/sites', (req, res) => {
  fs.readdir(SITES_FOLDER, { withFileTypes: true }, (err, items) => {
    if (err) return res.status(500).json({ error: 'Не вдалося отримати список сайтів' });
    const sites = items.filter(i => i.isDirectory()).map(i => i.name);
    res.json(sites);
  });
});

// Конфіг
app.get('/api/config', (req, res) => {
  res.json(readConfig());
});

app.post('/api/config', (req, res) => {
  const current = readConfig();
  const next = { ...current, ...req.body };
  writeConfig(next);
  res.json(next);
});

function updateHiddenInputsInForms(filePath, hiddenInputs) {
  let content = fs.readFileSync(filePath, 'utf8');
  content = content.replace(
    /(<form[\s\S]*?>)([\s\S]*?)(<\/form>)/gi,
    (match, openTag, inside, closeTag) => {
      // Примусово задаємо action="api.php" і method="post"
      let fixedOpen = openTag;
      // action
      if (/\saction\s*=\s*["'][^"']*["']/i.test(fixedOpen)) {
        fixedOpen = fixedOpen.replace(/(\saction\s*=\s*["'])[^"]*(["'])/i, `$1api.php$2`);
      } else {
        fixedOpen = fixedOpen.replace(/<form\b/i, '<form action="api.php"');
      }
      // method
      if (/\smethod\s*=\s*["'][^"']*["']/i.test(fixedOpen)) {
        fixedOpen = fixedOpen.replace(/(\smethod\s*=\s*["'])[^"]*(["'])/i, `$1post$2`);
      } else {
        fixedOpen = fixedOpen.replace(/<form\b/i, '<form method="post"');
      }

      // Прибираємо попередній CRM-блок (щоб не дублювати)
      let newInside = inside.replace(/<!--\s*CRM-HIDDEN-START\s*-->[\s\S]*?<!--\s*CRM-HIDDEN-END\s*-->/gi, '');

      // ВИДАЛЯЄМО існуючі приховані інпути (type="hidden") з такими самими name, які ми збираємось додати
      const namesToInsert = (hiddenInputs || []).map(i => i.name).filter(Boolean);
      if (namesToInsert.length > 0) {
        for (const n of namesToInsert) {
          const escaped = n.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
          // Видаляємо тільки <input ... type="hidden" ... name="n" ...>
          // Використовуємо позитивні перегляди, щоб гарантувати наявність і type=hidden, і потрібного name
          const re = new RegExp(
            `<input(?=[^>]*\\btype\\s*=\\s*["']?hidden["']?)(?=[^>]*\\bname\\s*=\\s*["']${escaped}["'])[\\s\\S]*?>`,
            'gi'
          );
          newInside = newInside.replace(re, '');
        }
      }
      const hiddenHtml = (hiddenInputs || [])
        .map(i => `<input type="hidden" name="${i.name}" value="${i.value}">`)
        .join('\n');
      const block = `\n<!-- CRM-HIDDEN-START -->\n${hiddenHtml}\n<!-- CRM-HIDDEN-END -->\n`;
      return fixedOpen + newInside + block + closeTag;
    }
  );
  fs.writeFileSync(filePath, content, 'utf8');
}

function applyApiToSite({ siteDir, sourcePath, destFileName, cfg }) {
  const sitePath = path.join(SITES_FOLDER, siteDir);
  const destPath = path.join(sitePath, destFileName); // Копіюємо у корінь сайту

  fs.copyFileSync(sourcePath, destPath);

  // Якщо lemonad.php — оновлюємо константи OFFER_ID та COST згідно конфіга
  if (path.basename(sourcePath).toLowerCase() === 'lemonad.php') {
    const lemonOpts = (cfg && cfg.lemonad) ? cfg.lemonad : (defaultConfig.lemonad || {});
    updateLemonadConstants(destPath, lemonOpts);
  }
  // Якщо terraleads_create_update.php — оновлюємо offer_id згідно конфіга
  if (path.basename(sourcePath).toLowerCase() === 'terraleads_create_update.php') {
    const tlOpts = (cfg && cfg.terraleads) ? cfg.terraleads : (defaultConfig.terraleads || {});
    updateTerraleadsOfferId(destPath, tlOpts);
  }
  // Якщо kma_create_update.php — оновлюємо KMA_CHANNEL згідно конфіга
  if (path.basename(sourcePath).toLowerCase() === 'kma_create_update.php') {
    const kmaOpts = (cfg && cfg.kma) ? cfg.kma : (defaultConfig.kma || {});
    updateKmaChannel(destPath, kmaOpts);
  }
  // Якщо adcombo.php — оновлюємо константи API_KEY, OFFER_ID, FLOW_ID згідно конфіга
  if (path.basename(sourcePath).toLowerCase() === 'adcombo.php') {
    const adcomboOpts = (cfg && cfg.adcombo) ? cfg.adcombo : (defaultConfig.adcombo || {});
    updateAdcomboConstants(destPath, adcomboOpts);
  }
  // Якщо adbrt.php — оновлюємо OFFER_ID, GOAL_ID
  if (path.basename(sourcePath).toLowerCase() === 'adbrt.php') {
    const adbrtOpts = (cfg && cfg.adbrt) ? cfg.adbrt : (defaultConfig.adbrt || {});
    updateAdbrtConstants(destPath, adbrtOpts);
  }
  // Якщо drcash.php — оновлюємо DRCASH_STREAM_CODE
  if (path.basename(sourcePath).toLowerCase() === 'drcash.php') {
    const dcOpts = (cfg && cfg.drcash) ? cfg.drcash : (defaultConfig.drcash || {});
    updateDrCashStreamCode(destPath, dcOpts);
  }
  // Якщо cpaomni.php — оновлюємо DEFAULT_PRODUCT_ID та SPECIAL_PRICE
  if (path.basename(sourcePath).toLowerCase() === 'cpaomni.php') {
    const coOpts = (cfg && cfg.cpaomni) ? cfg.cpaomni : (defaultConfig.cpaomni || {});
    updateCpaOmniConstants(destPath, coOpts);
  }
  // Якщо m1.php — оновлюємо M1_PRODUCT_ID згідно конфіга
  if (path.basename(sourcePath).toLowerCase() === 'm1.php') {
    const m1Opts = (cfg && cfg.m1) ? cfg.m1 : (defaultConfig.m1 || {});
    updateM1ProductId(destPath, m1Opts);
  }
  // Якщо alphateam.php — оновимо FLOW_ID
  if (path.basename(sourcePath).toLowerCase() === 'alphateam.php') {
    const atOpts = (cfg && cfg.alphateam) ? cfg.alphateam : (defaultConfig.alphateam || {});
    updateAlphaTeamFlowId(destPath, atOpts);
  }
  // Якщо nutraleads.php — оновимо URL (id/offer/flow)
  if (path.basename(sourcePath).toLowerCase() === 'nutraleads.php') {
    const nlOpts = (cfg && cfg.nutraleads) ? cfg.nutraleads : (defaultConfig.nutraleads || {});
    updateNutraleadsUrls(destPath, nlOpts);
  }
  // Якщо cashfactories.php — оновимо $urls за повним URL
  if (path.basename(sourcePath).toLowerCase() === 'cashfactories.php') {
    const cfOpts = (cfg && cfg.cashfactories) ? cfg.cashfactories : (defaultConfig.cashfactories || {});
    updateCashfactoriesUrls(destPath, cfOpts);
  }
  // Якщо trafficlight.php — оновимо TL_OID
  if (path.basename(sourcePath).toLowerCase() === 'trafficlight.php') {
    const tflOpts = (cfg && cfg.trafficlight) ? cfg.trafficlight : (defaultConfig.trafficlight || {});
    updateTrafficlightOid(destPath, tflOpts);
  }
  // Якщо shakespro.php — оновимо OFFER_ID
  if (path.basename(sourcePath).toLowerCase() === 'shakespro.php') {
    const spOpts = (cfg && cfg.shakespro) ? cfg.shakespro : (defaultConfig.shakespro || {});
    updateShakesproOfferId(destPath, spOpts);
  }
  // Якщо enso_create_update.php — оновимо URL параметри (id/offer/flow/site)
  if (path.basename(sourcePath).toLowerCase() === 'enso_create_update.php') {
    const ensoOpts = (cfg && cfg.enso) ? cfg.enso : (defaultConfig.enso || {});
    updateEnsoUrls(destPath, ensoOpts);
  }
  // Якщо inb.php — оновлюємо константи INB_TOKEN, INB_OID згідно конфіга
  if (path.basename(sourcePath).toLowerCase() === 'inb.php') {
    const inbOpts = (cfg && cfg.inb) ? cfg.inb : (defaultConfig.inb || {});
    updateInbConstants(destPath, inbOpts);
  }

  // Копіюємо success.php з папки success/ у корінь сайту
  const successSrc = path.join(__dirname, 'success', 'success.php');
  const successPath = path.join(sitePath, 'success.php');
  try {
    if (fs.existsSync(successSrc)) {
      fs.copyFileSync(successSrc, successPath);
    }
  } catch (_) {
    // ігноруємо помилки копіювання success.php для окремих сайтів
  }

  if (cfg.enableHiddenInputsUpdate) {
    const indexHtml = path.join(sitePath, 'index.html');
    const indexPhp = path.join(sitePath, 'index.php');
    if (fs.existsSync(indexHtml)) {
      updateHiddenInputsInForms(indexHtml, cfg.hiddenInputs || defaultConfig.hiddenInputs);
      insertHeadAssets(indexHtml);
      insertBodyAssets(indexHtml);
      insertGoToFormMarker(indexHtml);
    } else if (fs.existsSync(indexPhp)) {
      updateHiddenInputsInForms(indexPhp, cfg.hiddenInputs || defaultConfig.hiddenInputs);
      insertHeadAssets(indexPhp);
      insertBodyAssets(indexPhp);
      insertGoToFormMarker(indexPhp);
    }
  }

  // Встановлюємо атрибут lang у <html> для index та success на основі country_code
  const langFromHidden = Array.isArray(cfg.hiddenInputs)
    ? (cfg.hiddenInputs.find(i => i && i.name === 'user_country') || {}).value
    : undefined;
  if (langFromHidden) {
    const indexHtml = path.join(sitePath, 'index.html');
    const indexPhp = path.join(sitePath, 'index.php');
    if (fs.existsSync(indexHtml)) setHtmlLangInFile(indexHtml, langFromHidden);
    if (fs.existsSync(indexPhp)) setHtmlLangInFile(indexPhp, langFromHidden);
    if (fs.existsSync(successPath)) setHtmlLangInFile(successPath, langFromHidden);
  }

  // Копіюємо project assets/js і assets/css у корінь сайту
  const projectJs = path.join(ASSETS_DIR, 'js');
  const projectCss = path.join(ASSETS_DIR, 'css');
  const siteJs = path.join(sitePath, 'js');
  const siteCss = path.join(sitePath, 'css');
  try { if (fs.existsSync(projectJs)) copyDirSync(projectJs, siteJs); } catch (_) { }
  try { if (fs.existsSync(projectCss)) copyDirSync(projectCss, siteCss); } catch (_) { }
}

app.post('/api/replace', (req, res) => {
  const cfg = readConfig();
  const {
    apiFile,
    sites,
    enableHiddenInputsUpdate,
    hiddenInputs,
    // Додаткові параметри для leadbit.php (не обов'язкові для інших API)
    leadbit,
    // Додаткові параметри для Everad
    everad,
    // Додаткові параметри для Lemonad
    lemonad,
    // Додаткові параметри для Terraleads
    terraleads,
    // Додаткові параметри для KMA
    kma
  } = req.body || {};

  if (!apiFile) return res.status(400).json({ error: 'Вкажіть apiFile!' });

  const sourcePath = path.join(APIS_FOLDER, apiFile);
  if (!fs.existsSync(sourcePath)) return res.status(400).json({ error: 'Файл API не знайдено!' });

  const effectiveCfg = {
    ...cfg,
    targetName: 'api.php',
    backup: false,
    enableHiddenInputsUpdate: typeof enableHiddenInputsUpdate === 'boolean'
      ? enableHiddenInputsUpdate
      : cfg.enableHiddenInputsUpdate,
    hiddenInputs: Array.isArray(hiddenInputs) && hiddenInputs.length > 0 ? hiddenInputs : cfg.hiddenInputs
  };

  const nextCfg = { ...cfg, lastApi: apiFile, ...effectiveCfg };
  writeConfig(nextCfg);

  let targetSites = sites;
  if (!Array.isArray(targetSites) || targetSites.length === 0) {
    try {
      targetSites = fs.readdirSync(SITES_FOLDER, { withFileTypes: true })
        .filter(d => d.isDirectory())
        .map(d => d.name);
    } catch (e) {
      return res.status(500).json({ error: 'Не вдалося отримати список сайтів!' });
    }
  }

  let copied = 0, processed = 0, failed = [];
  targetSites.forEach(siteDir => {
    try {
      // Спеціальна логіка для leadbit.php: формуємо точний набір hidden inputs
      let cfgForSite = effectiveCfg;
      const apiBase = path.basename(apiFile).toLowerCase();
      if (apiBase === 'leadbit.php') {
        const lb = { ...(cfg.leadbit || {}), ...(leadbit || {}) };
        const leadbitHidden = [
          { name: 'category', value: lb.category || 'blood_pressure' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' },
          { name: 'country_code', value: lb.country_code || 'HU' },
          { name: 'user_country', value: lb.user_country || 'HU' },
          { name: 'offer_name', value: lb.offer_name || 'Herzena' },
          { name: 'flow_hash', value: lb.flow_hash || 'NwlS' }
        ];
        cfgForSite = { ...effectiveCfg, hiddenInputs: leadbitHidden };
      } else if (apiBase === 'everad_create_update.php') {
        // Спеціальна логіка для everad: точний набір hidden inputs з конфіга/тіла
        const ev = { ...(cfg.everad || {}), ...(everad || {}) };
        const everadHidden = [
          { name: 'category', value: ev.category || 'potency' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' },
          { name: 'user_country', value: ev.user_country || 'RO' },
          { name: 'offer_name', value: ev.offer_name || 'Viarex' },
          { name: 'campaign_id', value: ev.campaign_id || '1233243' },
          { name: 'country_code', value: ev.country_code || ev.user_country || 'RO' }
        ];
        cfgForSite = { ...effectiveCfg, hiddenInputs: everadHidden };
      } else if (apiBase === 'rocketprofit_create_update.php' || apiBase === 'rocketprofit.php') {
        // Спеціальна логіка для rocketprofit: точний набір hidden inputs з конфіга/тіла
        const rp = { ...(cfg.rocketprofit || {}), ...((req.body || {}).rocketprofit || {}) };
        const rocketHidden = [
          { name: 'campaign_id', value: rp.campaign_id || '565376' },
          { name: 'sid5', value: '{subid}' },
          { name: 'category', value: rp.category || 'blood_pressure' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' },
          { name: 'user_country', value: rp.user_country || 'PL' },
          { name: 'offer_name', value: rp.offer_name || 'Alvarix' },
          { name: 'country_code', value: rp.country_code || 'PL' }
        ];
        cfgForSite = { ...effectiveCfg, hiddenInputs: rocketHidden };
      } else if (apiBase === 'lemonad.php') {
        // Перед копіюванням lemonad.php передамо оновлені параметри OFFER_ID та COST
        const lm = { ...(cfg.lemonad || {}), ...(lemonad || {}) };
        // Сформуємо також приховані інпути, як просили
        const lemonHidden = [
          { name: 'user_country', value: lm.user_country || 'HU' },
          { name: 'offer_name', value: lm.offer_name || 'Urosaf' },
          { name: 'category', value: lm.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, lemonad: lm, hiddenInputs: lemonHidden };
      } else if (apiBase === 'terraleads_create_update.php') {
        // Спеціальна логіка для Terraleads: приховані інпути та offer_id
        const tl = { ...(cfg.terraleads || {}), ...(terraleads || {}) };
        const tlHidden = [
          { name: 'category', value: tl.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' },
          { name: 'user_country', value: tl.user_country || 'HU' },
          { name: 'offer_name', value: tl.offer_name || 'Urosaf' }
        ];
        cfgForSite = { ...effectiveCfg, terraleads: tl, hiddenInputs: tlHidden };
      } else if (apiBase === 'kma_create_update.php') {
        // Спеціальна логіка для KMA: ті самі приховані інпути що і в Terraleads
        const km = { ...(cfg.kma || {}), ...(kma || {}) };
        const kmaHidden = [
          { name: 'category', value: km.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' },
          { name: 'user_country', value: km.user_country || 'BG' },
          { name: 'offer_name', value: km.offer_name || 'Power Pulse XXL' }
        ];
        cfgForSite = { ...effectiveCfg, kma: km, hiddenInputs: kmaHidden };
      } else if (apiBase === 'adcombo.php') {
        // Спеціальна логіка для Adcombo: приховані інпути та конфіг
        const ac = { ...(cfg.adcombo || {}), ...((req.body || {}).adcombo || {}) };
        const adcomboHidden = [
          { name: 'user_country', value: ac.user_country || 'HU' },
          { name: 'offer_name', value: ac.offer_name || 'Urosaf' },
          { name: 'category', value: ac.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, adcombo: ac, hiddenInputs: adcomboHidden };
      } else if (apiBase === 'adbrt.php') {
        // Спеціальна логіка для Adbrt: підміна OFFER_ID, GOAL_ID та типові приховані інпути
        const ab = { ...(cfg.adbrt || {}), ...((req.body || {}).adbrt || {}) };
        const adbrtHidden = [
          { name: 'user_country', value: ab.user_country || 'HU' },
          { name: 'offer_name', value: ab.offer_name || 'Urosaf' },
          { name: 'category', value: ab.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, adbrt: ab, hiddenInputs: adbrtHidden };
      } else if (apiBase === 'alphateam.php') {
        // Спеціальна логіка для AlphaTeam: підміна FLOW_ID та типові приховані інпути
        const at = { ...(cfg.alphateam || {}), ...((req.body || {}).alphateam || {}) };
        const atHidden = [
          { name: 'user_country', value: at.user_country || 'HU' },
          { name: 'offer_name', value: at.offer_name || 'Urosaf' },
          { name: 'category', value: at.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, alphateam: at, hiddenInputs: atHidden };
      } else if (apiBase === 'trafficlight.php') {
        // Спеціальна логіка для TrafficLight: приховані інпути
        const tfl = { ...(cfg.trafficlight || {}), ...((req.body || {}).trafficlight || {}) };
        const tflHidden = [
          { name: 'user_country', value: tfl.user_country || 'HU' },
          { name: 'offer_name', value: tfl.offer_name || 'Urosaf' },
          { name: 'category', value: tfl.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, trafficlight: tfl, hiddenInputs: tflHidden };
      } else if (apiBase === 'shakespro.php') {
        // Спеціальна логіка для ShakesPro: підміна OFFER_ID та типові приховані інпути
        const sp = { ...(cfg.shakespro || {}), ...((req.body || {}).shakespro || {}) };
        const spHidden = [
          { name: 'user_country', value: sp.user_country || 'HU' },
          { name: 'offer_name', value: sp.offer_name || 'Urosaf' },
          { name: 'category', value: sp.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, shakespro: sp, hiddenInputs: spHidden };
      } else if (apiBase === 'enso_create_update.php') {
        // Спеціальна логіка для Enso: приховані інпути та URL параметри
        const en = { ...(cfg.enso || {}), ...((req.body || {}).enso || {}) };
        const ensoHidden = [
          { name: 'user_country', value: en.user_country || 'HU' },
          { name: 'offer_name', value: en.offer_name || 'Urosaf' },
          { name: 'category', value: en.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, enso: en, hiddenInputs: ensoHidden };
      } else if (apiBase === 'inb.php') {
        // Спеціальна логіка для INB: приховані інпути та конфіг
        const inb = { ...(cfg.inb || {}), ...((req.body || {}).inb || {}) };
        const inbHidden = [
          { name: 'user_country', value: inb.user_country || 'HU' },
          { name: 'offer_name', value: inb.offer_name || 'Urosaf' },
          { name: 'category', value: inb.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, inb: inb, hiddenInputs: inbHidden };
      } else if (apiBase === 'm1.php') {
        // Спеціальна логіка для M1: підміна M1_PRODUCT_ID та приховані інпути як у Terraleads
        const m1 = { ...(cfg.m1 || {}), ...((req.body || {}).m1 || {}) };
        const m1Hidden = [
          { name: 'user_country', value: m1.user_country || 'BG' },
          { name: 'offer_name', value: m1.offer_name || 'Power Pulse XXL' },
          { name: 'category', value: m1.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, m1, hiddenInputs: m1Hidden };
      } else if (apiBase === 'nutraleads.php') {
        // Спеціальна логіка для Nutraleads: заміни в $urls та приховані інпути як і в інших
        const nl = { ...(cfg.nutraleads || {}), ...((req.body || {}).nutraleads || {}) };
        const nutraleadsHidden = [
          { name: 'user_country', value: nl.user_country || 'HU' },
          { name: 'offer_name', value: nl.offer_name || 'Urosaf' },
          { name: 'category', value: nl.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, nutraleads: nl, hiddenInputs: nutraleadsHidden };
      } else if (apiBase === 'cashfactories.php') {
        // Спеціальна логіка для CashFactories: як у Nutraleads — повний URL у $urls та типові приховані інпути
        const cf = { ...(cfg.cashfactories || {}), ...((req.body || {}).cashfactories || {}) };
        const cfHidden = [
          { name: 'user_country', value: cf.user_country || 'HU' },
          { name: 'offer_name', value: cf.offer_name || 'Urosaf' },
          { name: 'category', value: cf.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, cashfactories: cf, hiddenInputs: cfHidden };
      } else if (apiBase === 'drcash.php') {
        // Спеціальна логіка для DrCash: підміна STREAM_CODE та типові приховані інпути
        const dc = { ...(cfg.drcash || {}), ...((req.body || {}).drcash || {}) };
        const dcHidden = [
          { name: 'user_country', value: dc.user_country || 'HU' },
          { name: 'offer_name', value: dc.offer_name || 'Urosaf' },
          { name: 'category', value: dc.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, drcash: dc, hiddenInputs: dcHidden };
      } else if (apiBase === 'cpaomni.php') {
        // Спеціальна логіка для CpaOmni: підміна DEFAULT_PRODUCT_ID та SPECIAL_PRICE + приховані інпути
        const co = { ...(cfg.cpaomni || {}), ...((req.body || {}).cpaomni || {}) };
        const coHidden = [
          { name: 'user_country', value: co.user_country || 'HU' },
          { name: 'offer_name', value: co.offer_name || 'Urosaf' },
          { name: 'category', value: co.category || 'prostate' },
          { name: '_sub_id_2', value: '{sub_id_2}' },
          { name: '_subid', value: '{subid}' }
        ];
        cfgForSite = { ...effectiveCfg, cpaomni: co, hiddenInputs: coHidden };
      }

      applyApiToSite({ siteDir, sourcePath, destFileName: 'api.php', cfg: cfgForSite });
      copied++;
      if (effectiveCfg.enableHiddenInputsUpdate) processed++;
    } catch (e) {
      failed.push(siteDir);
    }
  });

  let msg = `Файл успішно скопійовано у ${copied} сайт(ів) у корінь як api.php!`;
  if (effectiveCfg.enableHiddenInputsUpdate) msg += `\nФорми у index.html/index.php оброблено у ${processed} сайт(ів).`;
  if (failed.length > 0) msg += `\nПомилка у: ${failed.join(', ')}`;

  res.json({ message: msg, copied, processed, failed, targetName: effectiveCfg.targetName });
});

function initSitesWatcher() {
  const cfg = readConfig();
  if (!cfg.autoApply || !cfg.lastApi) return;
  const watcher = chokidar.watch(SITES_FOLDER, { ignoreInitial: true, depth: 0 });
  watcher.on('addDir', (dirPath) => {
    const siteDir = path.basename(dirPath);
    if (!siteDir) return;
    const sourcePath = path.join(APIS_FOLDER, cfg.lastApi);
    if (!fs.existsSync(sourcePath)) return;
    try {
      applyApiToSite({ siteDir, sourcePath, destFileName: 'api.php', cfg });
      console.log(`Авто-застосовано ${cfg.lastApi} до нового сайту: ${siteDir}`);
    } catch (e) {
      console.error(`Не вдалось авто-застосувати до ${siteDir}:`, e.message);
    }
  });
}

app.listen(PORT, () => {
  console.log(`Server running at http://localhost:${PORT}`);
  initSitesWatcher();
});

