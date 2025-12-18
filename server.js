const express = require('express');
const fs = require('fs');
const path = require('path');
const chokidar = require('chokidar');

const app = express();
const PORT = process.env.PORT || 3000;

const APIS_FOLDER = process.env.API_SOURCE_FOLDER
  ? path.resolve(__dirname, process.env.API_SOURCE_FOLDER)
  : path.join(__dirname, 'apis');
const APIS_CRYPTO_FOLDER = path.join(__dirname, 'apis-crypto');
const CRYPTO_CONNECTOR = 'connector.js';
function updateCryptoConnectorConstants(filePath, opts = {}) {
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const funnel = (opts.funnel || 'MaibInvest').replace(/"/g, '\"');
    const lang = (opts.lang || 'RU').replace(/"/g, '\"');
    const landingLang = (opts.landingLang || 'RU').replace(/"/g, '\"');
    const offerName = (opts.offerName || 'MaibInvest').replace(/"/g, '\"');
    const offerLang = (opts.offerLang || 'md').replace(/"/g, '\"');

    // Replace a single key: value pair (case-insensitive) like funnel: "...")
    const replaceKey = (src, key, value) => {
      const pattern = new RegExp(`\\b${key}\\b\\s*:\\s*["'][^"']*["']`, 'i');
      return src.replace(pattern, `${key}: "${value}"`);
    };

    content = replaceKey(content, 'funnel', funnel);
    content = replaceKey(content, 'lang', lang);
    content = replaceKey(content, 'landingLang', landingLang);

    // Replace defaults inside getOfferSettings (name/lang fallback values)
    const replaceOfferField = (src, key, value) => {
      const pattern = new RegExp(
        `${key}\\s*:\\s*searchParams\\?\\.get\\(\\s*["']${key}["']\\s*\\)\\s*\\?\\?\\s*['"][^'"']*['"]`,
        'i'
      );
      return src.replace(pattern, `${key}: searchParams?.get("${key}") ?? "${value}"`);
    };
    content = replaceOfferField(content, 'name', offerName);
    content = replaceOfferField(content, 'lang', offerLang);

    fs.writeFileSync(filePath, content, 'utf8');
  } catch (e) {
    console.warn('Cannot update crypto connector constants', e.message);
  }
}
const SITES_FOLDER = path.join(__dirname, 'sites');
const CONFIG_PATH = path.join(__dirname, 'crm-config.json');
const ASSETS_DIR = path.join(__dirname, 'assets');

const defaultConfig = {
  mode: 'nutra',
  autoApply: false,
  lastApi: '',
  enableHiddenInputsUpdate: true,
  country_code: 'MD',
  phone_code: '',
  hiddenInputs: [
    { name: '_subid', value: '{subid}' },
    { name: 'country_code', value: 'MD' },
    { name: 'phone_code', value: '' }
  ]
};

function readConfigRaw() {
  try {
    const raw = JSON.parse(fs.readFileSync(CONFIG_PATH, 'utf8'));
    return raw && typeof raw === 'object' ? raw : {};
  } catch (_) {
    return {
      mode: 'nutra',
      nutraConfig: { ...defaultConfig },
      cryptoConfig: { ...defaultConfig, mode: 'crypto' }
    };
  }
}

function writeConfig(obj) {
  fs.writeFileSync(CONFIG_PATH, JSON.stringify(obj, null, 2), 'utf8');
}

function getEffectiveConfig(raw, mode) {
  const modeKey = mode === 'crypto' ? 'cryptoConfig' : 'nutraConfig';
  const modeCfg = raw && raw[modeKey] ? raw[modeKey] : {};
  return { ...defaultConfig, ...modeCfg, mode };
}

function readConfig() {
  const raw = readConfigRaw();
  const mode = raw.mode === 'crypto' ? 'crypto' : 'nutra';
  return getEffectiveConfig(raw, mode);
}

app.use(express.json({ limit: '2mb' }));
app.use(express.static(path.join(__dirname, 'public')));

// Додає підключення crypto-конектора перед </body>, без дублікатів
function insertCryptoConnectorScript(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const scriptRe = /<script[^>]+src\s*=\s*["']\.\/js\/connector\.js["'][^>]*>\s*<\/script>/i;
    content = content.replace(/<!--\s*CRM-CRYPTO-CONNECTOR\s*START\s*-->[\s\S]*?<!--\s*CRM-CRYPTO-CONNECTOR\s*END\s*-->/gi, '');
    if (!/<\/body>/i.test(content)) return;
    const block = `\n<!-- CRM-CRYPTO-CONNECTOR START -->\n<script src="./js/connector.js"></script>\n<!-- CRM-CRYPTO-CONNECTOR END -->\n`;
    if (scriptRe.test(content)) {
      content = content.replace(scriptRe, block.trim());
      content = content.replace(/(<!--\s*CRM-CRYPTO-CONNECTOR\s*START\s*-->[\s\S]*?<!--\s*CRM-CRYPTO-CONNECTOR\s*END\s*-->)/gi, block.trim());
    } else {
      content = content.replace(/<\/body>/i, block + '</body>');
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ignore
  }
}

// Додає підключення crypto mail.js перед </body>, без дублікатів
function insertCryptoMailScript(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const scriptRe = /<script[^>]+src\s*=\s*["']\.\/js\/mail\.js["'][^>]*>\s*<\/script>/i;
    content = content.replace(/<!--\s*CRM-CRYPTO-MAIL\s*START\s*-->[\s\S]*?<!--\s*CRM-CRYPTO-MAIL\s*END\s*-->/gi, '');
    if (!/<\/body>/i.test(content)) return;
    const block = `\n<!-- CRM-CRYPTO-MAIL START -->\n<script src="./js/mail.js"></script>\n<!-- CRM-CRYPTO-MAIL END -->\n`;
    if (scriptRe.test(content)) {
      content = content.replace(scriptRe, block.trim());
      content = content.replace(/(<!--\s*CRM-CRYPTO-MAIL\s*START\s*-->[\s\S]*?<!--\s*CRM-CRYPTO-MAIL\s*END\s*-->)/gi, block.trim());
    } else {
      content = content.replace(/<\/body>/i, block + '</body>');
    }
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ignore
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

// Додає підключення CSS для intlTelInput у <head> без дублікатів
function insertHeadAssets(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
      const cssDir = path.join(ASSETS_DIR, 'css');
      const cssFiles = fs.existsSync(cssDir)
        ? fs.readdirSync(cssDir).filter(f => f.toLowerCase().endsWith('.css'))
        : [];
      if (cssFiles.length === 0) return;

      let content = fs.readFileSync(filePath, 'utf8');
      content = content.replace(/<!--\s*CRM-ASSETS-HEAD\s*START\s*-->[\s\S]*?<!--\s*CRM-ASSETS-HEAD\s*END\s*-->/gi, '');

      // прибираємо існуючі підключення саме цих css, щоб не дублювати
      cssFiles.forEach(css => {
        const escaped = css.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const re = new RegExp(`<link[^>]+href\\s*=\\s*["']\\./css/${escaped}["'][^>]*>\\s*`, 'gi');
        content = content.replace(re, '');
      });

      const links = cssFiles.map(css => `<link rel="stylesheet" href="./css/${css}">`).join('\n');
      const clarityBlock = `\n<!-- CRM-CLARITY START -->\n<script type="text/javascript">\n    (function (c, l, a, r, i, t, y) {\n      c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments) };\n      t = l.createElement(r); t.async = 1; t.src = "https://www.clarity.ms/tag/" + i;\n      y = l.getElementsByTagName(r)[0]; y.parentNode.insertBefore(t, y);\n    })(window, document, "clarity", "script", "u4xd9a7yk2");\n    const landingId = "{landing_id}";\n    const offerId = "{offer_id}";\n    const buyer = "{sub_id_2}";\n    const country = "{country}";\n    landingId && clarity("set", "landing_id", landingId);\n    offerId && clarity("set", "offer", offerId);\n    buyer && clarity("set", "buyer", buyer);\n    country && clarity("set", "country", country);\n  </script>\n<!-- CRM-CLARITY END -->\n`;
      const block = `\n<!-- CRM-ASSETS-HEAD START -->\n${links}\n${clarityBlock}<!-- CRM-ASSETS-HEAD END -->\n`;
    if (!/<\/head>/i.test(content)) return;
    content = content.replace(/<\/head>/i, block + '</head>');
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ignore
  }
}

// Додає підключення JS (intlTelInput.js та utils.js) перед </body> без дублікатів
function insertBodyAssets(filePath) {
  if (!fs.existsSync(filePath)) return;
  try {
    let content = fs.readFileSync(filePath, 'utf8');
    const block = `\n<!-- CRM-ASSETS-BODY START -->\n<script src="./js/intlTelInput.js"></script>\n<script src="./js/utils.js"></script>\n<!-- CRM-ASSETS-BODY END -->\n`;
    content = content.replace(/<!--\s*CRM-ASSETS-BODY\s*START\s*-->[\s\S]*?<!--\s*CRM-ASSETS-BODY\s*END\s*-->/gi, '');
    // приберемо існуючі підключення, щоб не дублювати
    content = content.replace(/<script[^>]+src\s*=\s*["']\.\/js\/intlTelInput(?:\.min)?\.js["'][^>]*>\s*<\/script>\s*/gi, '');
    content = content.replace(/<script[^>]+src\s*=\s*["']\.\/js\/utils\.js["'][^>]*>\s*<\/script>\s*/gi, '');
    if (!/<\/body>/i.test(content)) return;
    content = content.replace(/<\/body>/i, block + '</body>');
    fs.writeFileSync(filePath, content, 'utf8');
  } catch (_) {
    // ignore
  }
}

function copyDirSync(src, dest) {
  if (!fs.existsSync(src)) return;
  const stat = fs.statSync(src);
  if (!stat.isDirectory()) return;
  fs.mkdirSync(dest, { recursive: true });
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const from = path.join(src, entry.name);
    const to = path.join(dest, entry.name);
    if (entry.isDirectory()) {
      copyDirSync(from, to);
    } else if (entry.isFile()) {
      fs.copyFileSync(from, to);
    }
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

function getApisFolderByMode(mode) {
  return mode === 'crypto' ? APIS_CRYPTO_FOLDER : APIS_FOLDER;
}

// Список API (файлів .php у відповідній папці для нутра/крипта)
app.get('/api/apis', (req, res) => {
  const mode = req.query.mode === 'crypto' ? 'crypto' : 'nutra';
  if (mode === 'crypto') {
    const connectorPath = path.join(APIS_CRYPTO_FOLDER, CRYPTO_CONNECTOR);
    return res.json(fs.existsSync(connectorPath) ? [CRYPTO_CONNECTOR] : []);
  }
  const folder = getApisFolderByMode(mode);
  fs.readdir(folder, (err, files) => {
    if (err) return res.status(500).json({ error: 'Не вдалося отримати список API' });
    const apis = files.filter(name => name.endsWith('.php'));
    res.json(apis);
  });
});

// Сумісність: старий маршрут, який теж читає з папки apis/
app.get('/api/offers', (req, res) => {
  const mode = req.query.mode === 'crypto' ? 'crypto' : 'nutra';
  if (mode === 'crypto') {
    const connectorPath = path.join(APIS_CRYPTO_FOLDER, CRYPTO_CONNECTOR);
    return res.json(fs.existsSync(connectorPath) ? [CRYPTO_CONNECTOR] : []);
  }
  const folder = getApisFolderByMode(mode);
  fs.readdir(folder, (err, files) => {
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

// Конфіг з режимами (nutra / crypto)
app.get('/api/config', (req, res) => {
  const raw = readConfigRaw();
  const mode = req.query.mode === 'crypto' ? 'crypto' : (raw.mode || 'nutra');
  const effective = getEffectiveConfig(raw, mode);
  res.json({ mode, config: effective });
});

app.post('/api/config', (req, res) => {
  const { mode: bodyMode, config: payload } = req.body || {};
  const mode = bodyMode === 'crypto' ? 'crypto' : 'nutra';
  const raw = readConfigRaw();
  const modeKey = mode === 'crypto' ? 'cryptoConfig' : 'nutraConfig';
  raw.mode = mode;
  raw[modeKey] = { ...(raw[modeKey] || {}), ...(payload || {}) };
  writeConfig(raw);
  res.json({ mode, config: getEffectiveConfig(raw, mode) });
});

function updateHiddenInputsInForms(filePath, hiddenInputs, options = {}) {
  const mode = options.mode === 'crypto' ? 'crypto' : 'nutra';
  let content = fs.readFileSync(filePath, 'utf8');
  content = content.replace(
    /(<form[\s\S]*?>)([\s\S]*?)(<\/form>)/gi,
    (match, openTag, inside, closeTag) => {
      // Примусово задаємо атрибути залежно від режиму
      let fixedOpen = openTag;
      if (mode === 'crypto') {
        // видаляємо action і ставимо onsubmit
        fixedOpen = fixedOpen.replace(/\saction\s*=\s*['"][^'"]*['"]/gi, '');
        fixedOpen = fixedOpen.replace(/\sonsubmit\s*=\s*['"][^'"]*['"]/gi, '');
        if (/\sonsubmit\s*=\s*['"][^'"]*['"]/i.test(fixedOpen)) {
          fixedOpen = fixedOpen.replace(/(\sonsubmit\s*=\s*['"]).*?(['"])/i, `$1onLeadSubmit(this)$2`);
        } else {
          fixedOpen = fixedOpen.replace(/<form\b/i, '<form onsubmit="onLeadSubmit(this)"');
        }
        // примусово post
        if (/\smethod\s*=\s*["'][^"']*["']/i.test(fixedOpen)) {
          fixedOpen = fixedOpen.replace(/(\smethod\s*=\s*["'])[^"]*(["'])/i, `$1post$2`);
        } else {
          fixedOpen = fixedOpen.replace(/<form\b/i, '<form method="post"');
        }
      } else {
        // Nutra: задаємо action="api.php" і method="post"
        if (/\saction\s*=\s*["'][^"']*["']/i.test(fixedOpen)) {
          fixedOpen = fixedOpen.replace(/(\saction\s*=\s*["'])[^"]*(["'])/i, `$1api.php$2`);
        } else {
          fixedOpen = fixedOpen.replace(/<form\b/i, '<form action="api.php"');
        }
        if (/\smethod\s*=\s*["'][^"']*["']/i.test(fixedOpen)) {
          fixedOpen = fixedOpen.replace(/(\smethod\s*=\s*["'])[^"]*(["'])/i, `$1post$2`);
        } else {
          fixedOpen = fixedOpen.replace(/<form\b/i, '<form method="post"');
        }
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

      const emailInputHtml = '<input type="email" name="email" placeholder="E-mail" style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; background-color: white; box-sizing: border-box; display:none;">';
      const hasEmailInput = /<input[^>]*\bname\s*=\s*["']email["'][^>]*>/i.test(newInside);
      if (!hasEmailInput) {
        newInside = `${emailInputHtml}\n${newInside}`;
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
  const destPath = path.join(sitePath, destFileName);

  // створюємо цільову директорію, якщо треба (для js/connector.js)
  const destDir = path.dirname(destPath);
  if (!fs.existsSync(destDir)) fs.mkdirSync(destDir, { recursive: true });

  fs.copyFileSync(sourcePath, destPath);

  // Якщо connector.js (crypto) — оновлюємо funnel/lang/landingLang за конфігом
  if (path.basename(sourcePath).toLowerCase() === 'connector.js') {
    const connectorOpts = {
      funnel: (cfg && cfg.funnel) || 'MaibInvest',
      lang: (cfg && cfg.lang) || 'RU',
      landingLang: (cfg && cfg.landingLang) || 'RU',
      offerName: (cfg && cfg.offerName) || 'MaibInvest',
      offerLang: (cfg && cfg.offerLang) || 'md'
    };
    updateCryptoConnectorConstants(destPath, connectorOpts);
  }

  // Копіюємо crypto mail.js у js/mail.js для crypto режиму
  if (cfg.mode === 'crypto') {
    const mailSrc = path.join(APIS_CRYPTO_FOLDER, 'mail.js');
    const mailDest = path.join(sitePath, 'js', 'mail.js');
    try {
      if (fs.existsSync(mailSrc)) {
        fs.mkdirSync(path.dirname(mailDest), { recursive: true });
        fs.copyFileSync(mailSrc, mailDest);
      }
    } catch (_) {
      // ігноруємо копіювання mail.js для окремих сайтів
    }
  }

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

  // Копіюємо сторінку успіху: для crypto беремо crsucces.php -> crsuccess.php, для nutra — success.php
  const isCryptoMode = cfg.mode === 'crypto';
  const successSrc = path.join(__dirname, 'success', isCryptoMode ? 'crsucces.php' : 'success.php');
  const successDestName = isCryptoMode ? 'crsuccess.php' : 'success.php';
  const successPath = path.join(sitePath, successDestName);
  try {
    if (fs.existsSync(successSrc)) {
      fs.copyFileSync(successSrc, successPath);
    }
  } catch (_) {
    // ігноруємо помилки копіювання success для окремих сайтів
  }

  const indexHtml = path.join(sitePath, 'index.html');
  const indexPhp = path.join(sitePath, 'index.php');

  if (cfg.enableHiddenInputsUpdate) {
    if (fs.existsSync(indexHtml)) {
      updateHiddenInputsInForms(indexHtml, cfg.hiddenInputs || defaultConfig.hiddenInputs, { mode: cfg.mode });
      if (cfg.mode === 'crypto') {
        insertCryptoConnectorScript(indexHtml);
        insertCryptoMailScript(indexHtml);
      }
      insertGoToFormMarker(indexHtml);
    } else if (fs.existsSync(indexPhp)) {
      updateHiddenInputsInForms(indexPhp, cfg.hiddenInputs || defaultConfig.hiddenInputs, { mode: cfg.mode });
      if (cfg.mode === 'crypto') {
        insertCryptoConnectorScript(indexPhp);
        insertCryptoMailScript(indexPhp);
      }
      insertGoToFormMarker(indexPhp);
    }
  }

  if (fs.existsSync(indexHtml)) {
    insertHeadAssets(indexHtml);
    insertBodyAssets(indexHtml);
  } else if (fs.existsSync(indexPhp)) {
    insertHeadAssets(indexPhp);
    insertBodyAssets(indexPhp);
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
  if (fs.existsSync(projectJs)) copyDirSync(projectJs, siteJs);
  if (fs.existsSync(projectCss)) copyDirSync(projectCss, siteCss);
}

app.post('/api/replace', (req, res) => {
  const rawCfg = readConfigRaw();
  const mode = req.body.mode === 'crypto' ? 'crypto' : (rawCfg.mode || 'nutra');
  const cfg = getEffectiveConfig(rawCfg, mode);

  const {
    apiFile,
    sites,
    enableHiddenInputsUpdate,
    hiddenInputs,
    country_code,
    phone_code,
    funnel,
    lang,
    landingLang,
    offerName,
    offerLang
  } = req.body || {};

  const apiFileName = mode === 'crypto' ? CRYPTO_CONNECTOR : apiFile;
  if (!apiFileName) return res.status(400).json({ error: 'Вкажіть apiFile!' });

  const apisFolder = getApisFolderByMode(mode);
  const sourcePath = path.join(apisFolder, apiFileName);
  if (!fs.existsSync(sourcePath)) return res.status(400).json({ error: 'Файл API не знайдено!' });

  const effectiveCountryCode = country_code || cfg.country_code || 'MD';
  const effectivePhoneCode = phone_code || cfg.phone_code || '';
  const effectiveFunnel = funnel || cfg.funnel || 'MaibInvest';
  const effectiveLang = lang || cfg.lang || 'RU';
  const effectiveLandingLang = landingLang || cfg.landingLang || 'RU';
  const effectiveOfferName = offerName || cfg.offerName || 'MaibInvest';
  const effectiveOfferLang = offerLang || cfg.offerLang || 'md';
  const baseHidden = [
    { name: '_subid', value: '{subid}' },
    { name: 'country_code', value: effectiveCountryCode },
    { name: 'phone_code', value: effectivePhoneCode }
  ];

  const effectiveCfg = {
    ...cfg,
    mode,
    targetName: mode === 'crypto' ? CRYPTO_CONNECTOR : 'api.php',
    backup: false,
    country_code: effectiveCountryCode,
    phone_code: effectivePhoneCode,
    funnel: effectiveFunnel,
    lang: effectiveLang,
    landingLang: effectiveLandingLang,
    offerName: effectiveOfferName,
    offerLang: effectiveOfferLang,
    enableHiddenInputsUpdate: typeof enableHiddenInputsUpdate === 'boolean'
      ? enableHiddenInputsUpdate
      : cfg.enableHiddenInputsUpdate,
    hiddenInputs: baseHidden
  };

  const mergedRaw = { ...rawCfg, mode };
  const modeKey = mode === 'crypto' ? 'cryptoConfig' : 'nutraConfig';
  mergedRaw[modeKey] = {
    ...(rawCfg[modeKey] || {}),
    ...effectiveCfg,
    lastApi: apiFileName,
    funnel: effectiveFunnel,
    lang: effectiveLang,
    landingLang: effectiveLandingLang,
    offerName: effectiveOfferName,
    offerLang: effectiveOfferLang
  };
  writeConfig(mergedRaw);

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
      const cfgForSite = { ...effectiveCfg, hiddenInputs: baseHidden };
      const destName = mode === 'crypto' ? path.join('js', CRYPTO_CONNECTOR) : 'api.php';
      applyApiToSite({ siteDir, sourcePath, destFileName: destName, cfg: cfgForSite });
      copied++;
      if (effectiveCfg.enableHiddenInputsUpdate) processed++;
    } catch (e) {
      failed.push(siteDir);
    }
  });

  let msg = `Файл успішно скопійовано у ${copied} сайт(ів)`;
  if (mode === 'crypto') {
    msg += ` як js/${CRYPTO_CONNECTOR}!`;
  } else {
    msg += ' у корінь як api.php!';
  }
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

