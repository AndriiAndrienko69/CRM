# Nutra CRM

Проста CRM для швидкої підстановки та розгортання PHP API на лендингах.

## Основні можливості
- Обирайте API-файл з `apis/` і розгорніть його як `api.php` у корені кожного сайту в `sites/<site>/`.
- Застосовуйте до вибраних сайтів або до всіх одразу.
- Автозастосування для нових папок у `sites/` (watcher).
- Оновлення прихованих інпутів у формах `index.html` / `index.php` з дедуплікацією існуючих.
- Автокопіювання `success/success.php` у корінь кожного сайту.
- Копіювання спільних ресурсів з `assets/js` і `assets/css` у корінь сайту.

## Швидкий старт
1) Встановіть залежності і запустіть локальний сервер UI

```sh
npm install
npm start
```

2) Відкрийте інтерфейс: http://localhost:3000/

## Структура репозиторію
```
apis/            # джерельні PHP-шаблони для партнерів (lemonad.php, nutraleads.php, ...)
assets/          # загальні JS/CSS, що копіюються у сайт
public/          # фронтенд-інтерфейс (адмінка)
sites/           # локальні робочі копії сайтів (ігноруються в Git)
success/         # шаблон сторінки успіху success.php
server.js        # бекенд (Express)
crm-config.json  # налаштування (створюється/оновлюється автоматично)
.gitignore       # включає /sites/
```

Примітка: Вміст папки `sites/` виключено з Git і не пушиться у репозиторій.

## Керування через UI: налаштування API
У UI оберіть файл API і (за наявності) налаштування для конкретної інтеграції. При натисканні “Застосувати”:
- API-шаблон копіюється у корінь кожного вибраного сайту як `api.php`.
- У `index.html`/`index.php` форми отримують блок прихованих input (CRM-HIDDEN), попередні аналогічні `name` видаляються.
- Підключаються загальні скрипти/стилі у `<head>` та перед `</body>` без дублювання попередніх підключень.
- У кожному сайті оновлюється/копіюється `success.php`.

## Підтримувані інтеграції та специфіка

### Leadbit
Hidden inputs додаються автоматично: `category`, `_sub_id_2`, `_subid`, `country_code`, `user_country`, `offer_name`, `flow_hash`.

### Everad
Hidden inputs: `category`, `_sub_id_2`, `_subid`, `user_country`, `offer_name`, `campaign_id`, `country_code`.

### Rocketprofit
Hidden inputs: `campaign_id`, `sid5` (ставиться `{subid}`), `category`, `_sub_id_2`, `_subid`, `user_country`, `offer_name`, `country_code`.

### Lemonad
- При копіюванні у файл підміняються константи `OFFER_ID` і `COST` згідно конфігу.
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### Terraleads
- В API підміняється `offer_id` у відповідних місцях.
- Hidden inputs: `category`, `_sub_id_2`, `_subid`, `user_country`, `offer_name`.

### KMA
- Підміняється `KMA_CHANNEL` у коді API.
- Hidden inputs як у Terraleads.

### Adcombo (нове)
- У файлі API підміняються константи `OFFER_ID`, `FLOW_ID` згідно конфіга (API_KEY залишається незмінним).
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### Adbrt (нове)
- У файлі API `adbrt.php` підміняються константи `OFFER_ID` та `GOAL_ID` на значення з UI/конфіга.
- Під час застосування у форми додаються приховані інпути: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### DrCash (нове)
- У файлі API `drcash.php` підміняється змінна `$DRCASH_STREAM_CODE` на значення з UI/конфіга (токен лишається фіксованим у файлі).
- Під час застосування у форми додаються приховані інпути: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### CpaOmni (нове)
- У файлі API `cpaomni.php` підміняються константи `DEFAULT_PRODUCT_ID` та `SPECIAL_PRICE` на значення з UI/конфіга. Якщо констант немає — вони додаються на початок файлу.
- Hidden inputs тепер уніфіковані: `_subid`, `country_code`, `phone_code` (значення `country_code` задається глобально в UI; `phone_code` може лишатись порожнім). Попередні приховані поля прибрані.

### AlphaTeam (нове)
- У файлі API `alphateam.php` підміняється константа `FLOW_ID` на значення з UI/конфіга.
- Під час застосування у форми додаються приховані інпути: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### Enso (нове)
- Тепер використовується лише повний URL для `$urls`.
- У UI є поле "Повне посилання (опціонально)", куди вставляється готовий рядок, наприклад:
  `https://ensotraffic.tech/api/wm/push.json?id=XXX&offer=YYY&flow=ZZZ&site=SSS`
- Під час застосування бекенд перезаписує весь блок `$urls = [ ... ];` одним рядком із цим посиланням.
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### INB (нове)
- У файлі API підміняється константа `INB_OID` згідно конфіга (токен залишається незмінним).
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### M1 (нове)
- У файлі API підміняється константа `M1_PRODUCT_ID` на значення з UI/конфіга.
- Приховані інпути додаються автоматично: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.
- На UI є секція "M1 параметри" з полями `product_id`, `user_country`, `offer_name`, `category`.

### Nutraleads (оновлено)
- Тепер використовується лише повний URL для `$urls`.
- У UI є поле “Повне посилання (опціонально)”, куди вставляється готовий рядок, наприклад:
  `https://nutraleads.com/api/wm/push.json?id=XXX&offer=14&flow=2650`
- Під час застосування бекенд перезаписує весь блок `$urls = [ ... ];` одним рядком із цим посиланням.
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### CashFactories (нове)
- Працює ідентично до Nutraleads/Enso: використовується повний URL для `$urls`.
- У UI є поле “Повне посилання (опціонально)”, куди вставляється готовий рядок, наприклад:
  `https://cashfactories.com/api/wm/push.json?id=XXX&offer=YYY&flow=ZZZ`
- Під час застосування бекенд перезаписує весь блок `$urls = [ ... ];` одним рядком із цим посиланням.
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### TrafficLight (нове)
- У файлі API підміняється константа `TL_OID` на значення з UI/конфіга (токен `TL_TOKEN` залишається незмінним).
- Hidden inputs: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

### ShakesPro (нове)
- У файлі API `shakespro.php` підміняється константа `OFFER_ID` на значення з UI/конфіга (інші константи, такі як `SHAKES_API_KEY` та `SHAKES_DOMAIN`, залишаються фіксованими в шаблоні).
- Під час застосування у форми додаються приховані інпути: `user_country`, `offer_name`, `category`, `_sub_id_2`, `_subid`.

## REST API бекенду
- GET `/api/apis` — список файлів у `apis/`.
- GET `/api/sites` — список сайтів у `sites/`.
- GET `/api/config` — поточний конфіг.
- POST `/api/config` — оновити конфіг.
- POST `/api/replace` — застосувати обраний API до сайтів.
  - Тіло: `{ apiFile, sites?, enableHiddenInputsUpdate?, hiddenInputs?, leadbit?, everad?, lemonad?, terraleads?, kma?, nutraleads? }`

## Додаткові нотатки
- Автозастосування: Увімкніть у конфігу “Авто” — після створення нової теки в `sites/` вибраний API застосовується автоматично.
- Дедуплікація інпутів: перед додаванням CRM-блоку видаляються існуючі `<input type="hidden" name="...">` з тими самими іменами.
- Підключення CSS/JS додаються без дублювання і загортаються у маркери, щоб повторне застосування не множило блоки.
- `sites/` ігнорується Git (`.gitignore`).

## Розробка
- Node.js 18+ (рекомендовано).
- Старт: `npm start` запускає Express на `http://localhost:3000` та UI з папки `public/`.

## Ліцензія
Internal/Private. Уточніть умови використання в межах вашої організації.
