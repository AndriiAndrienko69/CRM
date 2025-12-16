// This is the main function which you need to connect on your lead form as a handler on submit event
function onLeadSubmit(form) {
    const firstName = getInputValueByName(form, 'name'); // first name | use your form input name
    const lastName = getInputValueByName(form, 'last');  // last name | use your form input name
    const email = getInputValueByName(form, 'email'); // email | use your form input name
    const phoneInput = form.querySelector('[name="phone"]');
    const iti = window.intlTelInputGlobals.getInstance(phoneInput);
    console.log(email);
    console.log(phoneInput);
  
    let e164 = '';
    try {
      e164 = iti.getNumber(window.intlTelInputUtils.numberFormat.E164) || '';
    } catch (e) {
    }
  
    const dialCode = iti.getSelectedCountryData()?.dialCode || '';
    const digits   = e164.replace(/^\+/, '');           // "447400123456"
    const nsn      = dialCode && digits.startsWith(dialCode)
      ? digits.slice(dialCode.length)                   // "7400123456"
      : digits;
 
    const phoneCodeField = form.querySelector('[name="phone_code"]');
    if (phoneCodeField) phoneCodeField.value = dialCode; // "44"
  
    const countryField = form.querySelector('[name="country_code"]');
    if (countryField) countryField.value = (iti.getSelectedCountryData()?.iso2 || countryField.value || '').toUpperCase();
  
    const phoneWithoutCode = nsn;                // "7400123456"
    const phoneWithCode    = dialCode + nsn;     // "447400123456"
    
    // const phonePlus = e164;                    // "+447400123456"
  
    saveProfileToLocalStorage({
      firstName,
      lastName,
      email,
      phoneWithoutCode,
      phoneWithCode,
      phoneCode: dialCode,
      geoCode: countryField ? countryField.value : null
    });
    
    console.log(firstName);
    console.log(lastName);
    console.log(email);
    console.log(phoneWithCode);

    // redirectToSuccessPage(); OR sendLead();
    sendLead();
}

function getInputValueByName(form, name) {
    const input = form.querySelector(`[name="${name}"]`);
    return input ? input.value : null;
}

// Function to send lead data
function sendLead() {
    const profileData = getProfileFromLocalStorage();
    const subFromInput = document.getElementById('sub_id')?.value?.trim();
    const subId = (subFromInput && subFromInput !== '{subid}')
      ? subFromInput
      : getSubId(); // fallback на твою функцію
  
    console.log('[sendLead] Profile Data: ', profileData);
    console.log('[sendLead] ClickID (used): ', subId);

    console.log('Profile Data: ', profileData);
    console.log('ClickID: ', subId);

    if(!profileData) {
        alert('No Profile Data Found');
        return;
    }

    const locationInfo = getLocationInfo();
    const url = new URL(window.location.href);
    const landingURL = url.origin.concat(url.pathname);
    const {affc, vtc, domain} = getConfig();
    
    const subs = getSUBs();
    const utms = getUTMs();
    const offerSettings = getOfferSettings();

    const data = {
        affc,
        vtc,
        subId,
        funnel: "MaibInvest", // Set your landing name here
        lang: "RU", // Set your landing language here
        landingLang: "RU", // Set your landing language here
        landingURL,
        profile: {
            firstName: profileData.firstName,
            lastName: profileData.lastName,
            email: profileData.email,
            phone: profileData.phoneWithCode,
            password: "Aa123Qrt!@", // use static pasword or that user passed
        },
        ip: locationInfo.ip,
        geo: (profileData.geoCode ?? locationInfo.geo).toUpperCase(), // use form geo code, if not set use by IP
        ...subs,
        ...utms
    };

    const xhr = new XMLHttpRequest();
    xhr.open("POST", `https://${domain}/api/external/integration/lead`, false);
    xhr.setRequestHeader("Content-Type", "application/json");
    xhr.setRequestHeader("Access-Control-Allow-Origin", "*");
    xhr.send(JSON.stringify(data));

    handleResponse(data, xhr, url);
}

// Function to handle response and redirect
function handleResponse(data, xhr, url) {
    if (xhr.status > 200 && xhr.status < 300) {
        // Fire FB pixel event
        onloadTrigger('Lead');
        const response = JSON.parse(xhr.response);
        localStorage.removeItem('profile-data');
        // Redirect lead to autologin page
        if (response.redirectUrl) {
            window.location.href = response.redirectUrl;
        } else {
            // Інакше — викликаємо локальний редірект на сторінку подяки
            redirectToSuccessPage();
        }
    } else {
        // Fire FB pixel event
        onloadTrigger('Lead');
        console.warn('Registration error: ', xhr.response);
        sendMessageToTelegram(data?.funnel, data, xhr.response);
        redirectToSuccessPage();
    }
}

// Get all query params from URL
function getQueryParams() {
    const params = new URLSearchParams(window.location.search);
    return params.toString();
}

// Redirect user to thankyou page
function redirectToSuccessPage() {
    const successPagePath = './crsuccess.php'; // USE YOUR PATH
    const queryParams = getQueryParams();
    const newUrl = `${successPagePath}?${queryParams}`;
    window.location.href = newUrl;
}

// Save user data to Local Storage
function saveProfileToLocalStorage(data) {
    localStorage.setItem('profile-data', JSON.stringify(data));
}

// Get user data from Local Storage
function getProfileFromLocalStorage() {
    const data = localStorage.getItem('profile-data');
    return data ? JSON.parse(data) : null;
}

// Function to get configuration data OR use default for one hub-affiliate connection
function getConfig() {
    const url = new URL(window.location.href);
    const {searchParams} = url;
    return {
        vtc: "VT-HP8XSRMKVS6E7",
        affc: searchParams.get('affc') ?? "AFF-77VNZJF7R7", // you can set static or pass value via query string
        domain: 'crmt1.space' // set your company domain
    };
}

// Function for sending failures to telegram bot to be able to not to miss registration data
function sendMessageToTelegram(offer, data, response) {
    const TELEGRAM_BOT_TOKEN = '7671671849:AAE5fED6epAkp98WtMK2rlHpU94rkRl-oVU';
    const TELEGRAM_CHAT_IDS = ['7389554623', '7588556505', '7228190553'];// Додай потрібні chat_id

    const url = `https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage`;

    const text = `<b>REGISTRATION FAILED:</b>\n
Lead transfer for <a href="${window.location.href}">offer ${offer}</a> has failed.
<b>Transfer request:</b>\n<code>${data ? JSON.stringify(data) : "NO_DATA"}</code>\n\n
<b>Transfer response:</b>\n<code>${response}</code>\n\n
#leads #transfer_failed`;

    TELEGRAM_CHAT_IDS.forEach(chatId => {
        const payload = {
            chat_id: chatId,
            parse_mode: 'HTML',
            text: text
        };

        const xhr = new XMLHttpRequest();
        xhr.open("POST", url, false);
        xhr.setRequestHeader("Content-Type", "application/json");
        xhr.send(JSON.stringify(payload));
    });
}

// Function to parse SUB identifiers from URL query params
function getSUBs() {
    const url = new URL(window.location.href);
    const {searchParams} = url;
    return {
        subId_a: searchParams?.get("sub1") ?? null, // you can set static or pass value via query string
        subId_b: searchParams?.get("sub2") ?? null, // you can set static or pass value via query string
        subId_c: searchParams?.get("sub3") ?? null, // you can set static or pass value via query string
        subId_d: searchParams?.get("sub4") ?? null, // you can set static or pass value via query string
        subId_e: searchParams?.get("sub5") ?? null, // you can set static or pass value via query string
        subId_f: searchParams?.get("sub6") ?? null, // you can set static or pass value via query string
    };
}

// Function to parse UTM identifiers from URL query params
function getOfferSettings() {
    const url = new URL(window.location.href);
    const {searchParams} = url;
    return {
        name: searchParams?.get("name") ?? 'MaibInvest', // you can set static or pass value via query string
        lang: searchParams?.get("lang") ?? 'md', // you can set static or pass value via query string
    };
}

// Function to parse UTM identifiers from URL query params
function getUTMs() {
    const url = new URL(window.location.href);
    const {searchParams} = url;
    return {
        utmId: searchParams?.get("utmId") ?? null, // you can set static or pass value via query string
        utmSource: searchParams?.get("utmSource") ?? null, // you can set static or pass value via query string
        utmCampaign: searchParams?.get("utmCampaign") ?? null, // you can set static or pass value via query string
        utmMedium: searchParams?.get("utmMedium") ?? null, // you can set static or pass value via query string
    };
}

// Function to get cookie value
function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
}

// Function to parse Click ID from URL query params or cookies
function getSubId() {
  // 1️⃣ Пробуємо взяти з URL (аналог POST у браузера — frontend не має POST, тому беремо query)
  const params = new URLSearchParams(window.location.search);
  let subid = params.get('_subid') || '';

  // 2️⃣ Якщо пусто або плейсхолдер "{subid}" — пробуємо з cookie
  if (!subid || subid === '{subid}') {
    subid = getCookie('_subid') || '';
  }

  // 3️⃣ Якщо й тут пусто — пробуємо з localStorage (зручно тримати, щоб не загубити)
  if (!subid) {
    subid = localStorage.getItem('subid') || '';
  }

  // 4️⃣ Якщо досі пусто — генеруємо fallback
  if (!subid) {
    subid = Date.now().toString();
  }

  // 5️⃣ Зберігаємо в localStorage, щоб не загубити на наступних сторінках
  localStorage.setItem('subid', subid);

  return subid;
}

// Function to get user location info
function getLocationInfo() {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'https://ipinfo.io/json', false);
    xhr.send();

    if (xhr.status === 200) {
        const response = JSON.parse(xhr.responseText);
        const {ip, country} = response;
        return {ip, geo: country};
    } else {
        console.error('Error fetching user info:', xhr.status);
    }
}

// Function to get Facebook pixel parameter
function getFBPixel() {
    const url = new URL(window.location.href);
    return url.searchParams.get("pid"); // you can pass your FB pixel ID via query param
}

// Function to trigger FB pixel on onload event
function onloadTrigger(event) {
    const pid = getFBPixel();
    console.log(`HERE YOURS PID: ${pid}`);

    !function (f, b, e, v, n, t, s) {
        if (f.fbq) return;
        n = f.fbq = function () {
            n.callMethod ?
                n.callMethod.apply(n, arguments) : n.queue.push(arguments)
        };
        if (!f._fbq) f._fbq = n;
        n.push = n;
        n.loaded = !0;
        n.version = '2.0';
        n.queue = [];
        t = b.createElement(e);
        t.async = !0;
        t.src = v;
        s = b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t, s)
    }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', pid);
    fbq('track', event);
}