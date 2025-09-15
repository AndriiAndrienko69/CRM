# Nutra CRM

Проста CRM для заміни PHP API у сайтах.

## Можливості
- Вибір API-файлу з папки `apis/` і копіювання у `sites/<site>/api.php` (у корінь сайту)
- Застосування до вибраних або до всіх сайтів
- Авто-застосування для нових сайтів (вочер)
- Оновлення прихованих інпутів у формах `index.html` / `index.php`
- Копіювання сторінки `success.php` у корінь кожного сайту (шаблон у `success/success.php`)

## Запуск
1. Встановіть залежності
2. Запустіть сервер і відкрийте UI

```sh
npm install
npm start
```

Відкрийте http://localhost:3000/

## Структура
```
apis/           # ваші джерельні PHP API файли (наприклад, lemon.php)
sites/          # папка із сайтами; у кожній теці файл буде скопійовано у корінь сайту
success/        # шаблон сторінки успіху; файл success.php копіюється в корінь кожного сайту
assets/         # загальні ресурси (js/, css/) — копіюються в корінь кожного сайту
public/         # фронтенд UI
server.js       # бекенд
crm-config.json # автоматично створюється при збереженні налаштувань
```

## API
- GET /api/apis — список файлів у `apis/`
- GET /api/sites — список сайтів у `sites/`
- GET /api/config — поточний конфіг
- POST /api/config — оновити конфіг
- POST /api/replace — застосувати API
  - body: `{ apiFile, sites?, enableHiddenInputsUpdate?, hiddenInputs?, leadbit?, everad?, rocketprofit? }`

## Примітки
- Для автозастосування ввімкніть опцію в конфігу (UI), оберіть API і залиште сервер запущеним.
- Оновлення прихованих інпутів: перед вставкою CRM-блоку видаляються існуючі інпути з такими самими `name`, щоб не було дублікатів.
- Файл `success/success.php` служить шаблоном і буде перезаписаний у кожному сайті.
- Папки `assets/js` і `assets/css` автоматично копіюються у `sites/<site>/js` та `sites/<site>/css` при застосуванні.

### Специфіка для ПП
- Leadbit: category, country_code, user_country, offer_name, flow_hash, плюс `_sub_id_2`, `_subid`.
- Everad: category, user_country, offer_name, плюс `_sub_id_2`, `_subid`.
- Rocketprofit: campaign_id, sid5 (встановлюється як `{subid}`), category, user_country, country_code, offer_name, плюс `_sub_id_2`, `_subid`.
