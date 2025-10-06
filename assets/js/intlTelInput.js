document.querySelectorAll("form").forEach(form => {
  form.querySelectorAll("input[type='tel']").forEach(phoneInput => {
  const submitButton = form.querySelector("button[type='submit'], input[type='submit']");
  let userStartedTyping = false;

  // 1. Отримуємо поточну мову сторінки
  const currentLang = (document.documentElement.lang || 'en').toLowerCase();

  // 2. Обʼєкт перекладів з доданою алжирською мовою (dz)
  const validationMessages = {
    // Core
    en: "Please enter a valid phone number.",
    es: "Por favor, introduzca un número de teléfono válido.",
    "es-mx": "Por favor, ingresa un número de teléfono válido.",
    fr: "Veuillez entrer un numéro de téléphone valide.",
    ci: "Veuillez entrer un numéro de téléphone valide.",
    de: "Bitte geben Sie eine gültige Telefonnummer ein.",
    it: "Si prega di inserire un numero di telefono valido.",
    pt: "Por favor, insira um número de telefone válido.", // PT-BR friendly
    "pt-pt": "Por favor, introduza um número de telefone válido.", // Portugal
    nl: "Voer een geldig telefoonnummer in.",

    // Nordics
    sv: "Vänligen ange ett giltigt telefonnummer.", // Swedish
    no: "Vennligst oppgi et gyldig telefonnummer.", // Norwegian (generic)
    nb: "Vennligst oppgi et gyldig telefonnummer.", // Bokmål
    nn: "Ver så snill å oppgi eit gyldig telefonnummer.", // Nynorsk
    da: "Indtast venligst et gyldigt telefonnummer.", // Danish
    fi: "Anna kelvollinen puhelinnumero.", // Finnish
    is: "Vinsamlegast sláðu inn gilt símanúmer.", // Icelandic

    // Baltics
    et: "Palun sisestage kehtiv telefoninumber.", // Estonian
    lv: "Lūdzu, ievadiet derīgu tālruņa numuru.", // Latvian
    lt: "Prašome įvesti galiojantį telefono numerį.", // Lithuanian

    // Central Europe
    cs: "Zadejte platné telefonní číslo, prosím.", // Czech
    cz: "Zadejte platné telefonní číslo, prosím.", // alias
    sk: "Zadajte platné telefónne číslo, prosím.", // Slovak
    pl: "Proszę wprowadzić prawidłowy numer telefonu.", // Polish
    hu: "Kérjük, adjon meg egy érvényes telefonszámot.", // Hungarian
    ro: "Vă rugăm să introduceți un număr de telefon valid.", // Romanian
    bg: "Моля, въведете валиден телефонен номер.", // Bulgarian

    // Balkans
    sl: "Prosimo, vnesite veljavno telefonsko številko.", // Slovenian
    hr: "Molimo unesite valjani broj telefona.", // Croatian
    sr: "Молимо унесите важећи број телефона.", // Serbian (Cyrillic)
    "sr-latn": "Molimo unesite važeći broj telefona.", // Serbian (Latin)
    bs: "Molimo unesite važeći broj telefona.", // Bosnian
    mk: "Ве молиме внесете валиден телефонски број.", // Macedonian
    sq: "Ju lutem, vendosni një numër telefoni të vlefshëm.", // Albanian
    el: "Παρακαλώ εισαγάγετε ένα έγκυρο αριθμό τηλεφώνου.", // Greek
    gr: "Παρακαλώ εισαγάγετε ένα έγκυρο αριθμό τηλεφώνου.", // alias

    // Western minors
    ga: "Cuir isteach uimhir teileafóin bhailí, le do thoil.", // Irish
    cy: "Rhowch rif ffôn dilys, os gwelwch yn dda.", // Welsh
    gd: "Cuir a-steach àireamh fòn dligheach, mas e do thoil e.", // Scottish Gaelic
    mt: "Jekk jogħġbok daħħal numru tat-telefon validu.", // Maltese
    ca: "Si us plau, introdueix un número de telèfon vàlid.", // Catalan
    gl: "Por favor, introduza un número de teléfono válido.", // Galician
    eu: "Mesedez, sartu baliozko telefono zenbaki bat.", // Basque

    // East Europe & neighbors
    ua: "Будь ласка, введіть дійсний номер телефону.", // Ukrainian (legacy code)
    uk: "Будь ласка, введіть дійсний номер телефону.", // Ukrainian (standard code)
    ru: "Пожалуйста, введите действительный номер телефона.", // Russian
    be: "Калі ласка, увядзіце сапраўдны нумар тэлефона.", // Belarusian

    // Extras already present
    tr: "Lütfen geçerli bir telefon numarası girin.", // Turkish
    dz: "يرجى إدخال رقم هاتف صالح.", // Algerian Arabic
    ge: "გთხოვთ, შეიყვანოთ სწორი ტელეფონის ნომერი.", // Georgian

  };

  function getValidationMessage() {
    // Exact match
    if (validationMessages[currentLang]) return validationMessages[currentLang];

    // Regional fallback: e.g., es-MX -> es
    const base = currentLang.split('-')[0];
    if (validationMessages[base]) return validationMessages[base];

    // Common alias fallback
    const aliasMap = { cz: 'cs', gr: 'el', ua: 'uk', 'pt-br': 'pt', 'es-es': 'es' };
    const alias = aliasMap[currentLang] || aliasMap[base];
    if (alias && validationMessages[alias]) return validationMessages[alias];

    return validationMessages["en"];
  }

  if (!window.intlTelInput) return;

  function getCookie(name) {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()\[\]\\\/\+^])/g, '\\$1') + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : '';
  }

  function resolveInitialCountry() {
    // 1) hidden input inside the same form (preferred)
    const hiddenEl = form.querySelector("input[name='user_country']")
      || form.querySelector("input[name='country_code']");
    let code = hiddenEl && hiddenEl.value;

    // 2) data attributes on form/body
    if (!code) code = form.getAttribute('data-user-country');
    if (!code) code = document.body.getAttribute('data-user-country');

    // 3) cookies used on some landings
    if (!code) code = getCookie('user_country_code') || getCookie('user_country');

    // 4) fallback
    code = (code || 'ro').toString().trim().toLowerCase();
    return code;
  }

  const iti = window.intlTelInput(phoneInput, {
    initialCountry: resolveInitialCountry(), // тягнемо з user_country
    separateDialCode: true,
    utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/utils.js"
  });

  function setMask() {
    if (!window.intlTelInputUtils) return;

    const exampleNumber = iti.getNumber(intlTelInputUtils.numberFormat.EXAMPLE);
    const dialCode = iti.getSelectedCountryData().dialCode;

    if (!exampleNumber || !dialCode) return;

    const localPart = exampleNumber.replace("+" + dialCode, "").trim();
    const mask = localPart.replace(/\d/g, "9");

    if (window.Inputmask) {
      Inputmask({ mask, showMaskOnHover: false }).mask(phoneInput);
    }
  }

  phoneInput.addEventListener("countrychange", () => {
    setTimeout(() => {
      setMask();
      if (userStartedTyping) {
        validatePhone();
      }
    }, 300);

    const country = iti.getSelectedCountryData();
    if (country.iso2 === "ua") {
      phoneInput.placeholder = "67 123 4567";
    }
  });

  window.addEventListener("load", () => setTimeout(setMask, 500));

  function validatePhone() {
    if (!iti.isValidNumber()) {
      phoneInput.setCustomValidity(getValidationMessage());
      submitButton.disabled = true;
      phoneInput.reportValidity();
    } else {
      phoneInput.setCustomValidity("");
      submitButton.disabled = false;
    }
  }

  phoneInput.addEventListener("input", () => {
    userStartedTyping = true;
    validatePhone();
  });

  form.addEventListener("submit", function(e) {
    if (!iti.isValidNumber()) {
      phoneInput.setCustomValidity(getValidationMessage());
      phoneInput.reportValidity();
      e.preventDefault();
      return;
    } else {
      phoneInput.setCustomValidity("");
    }

    // Замінюємо значення інпута на міжнародний формат
    phoneInput.value = iti.getNumber();
  });
  });
});