var countryToExampleMobileNumber = {
    AL: '+355 XX 123456', // Albania
    AM: '+374 98 XXX XXX', // Armenia
    AO: '+244 XXX XXX XXX', // Angola
    AR: '+54 X XX 1234 5678', // Argentina
    AZ: '+994 XX 1234567', // Azerbaijan
    BO: '+591 2 XXXXXXX', // Bolivia
    DZ: '+213 yy xx xx xx', // Algeria
    BA: '+387 61 123456', // Bosnia & Herzegovina
    BJ: '+229 XXXX XXXX', // Benin
    BG: '+359 XX 1234567', // Bulgaria
    BS: '+1 XXX 555 1234', // Bahamas
    BY: '+375 XX 1234567', // Belarus
    CA: '+1 XXX 555 1234', // Canada
    CL: '+56 9 1234 5678', // Chile
    CO: '+57 3 123456789', // Colombia
    CR: '+506 6 345 6789', // Costa Rica
    DO: '+1 809 555 1234', // Dominican Republic
    EC: '+593 9 123 4567', // Ecuador
    EG: '+20 10 12345678', // Egypt
    ES: '+34 612 34 56 78', // Spain
    GE: '+995 599 123456', // Georgia
    GT: '+502 3 345 6789', // Guatemala
    HN: '+504 9123-4567', // Honduras
    HU: '+36 123 123-123', // Hungary
    HR: '+385 91 2345 678', // Croatia
    JO: '+962 XXX XXX XXX', //
    IN: '+91 9X 2345 6789', // India (X denotes the second digit of the mobile operator's code)
    KE: '+254 7 1234567', // Kenya
    KG: '+996 7 1234567', // Kirghizstan
    KW: '+965 5 123 4567', // Kuwait
    KZ: '+7 707 1234567', // Kazakhstan
    LY: '+218 XX XXX XXXX', // Libyan Arab Jamahiriya
    LT: '+370 6 1234567', // Lithuania
    MA: '+212 6 12345678', // Morocco
    ME: '+382 XX XXX XXX', // Montenegro
    MD: '+373 6 1234567', // Moldova
    MK: '+389 xx xxx xxx', //
    ML: '+223 65 12 3456', // Mali
    MX: '+52 55 XXXX XXXX', // Mexico
    MY: '+60 11 1234 5678', // Malaysia
    NG: '+234 XX XXXX XXXX', // Nigeria
    NI: '+505 8 1234567', // Nicaragua
    NL: "+31 6 XXXX XXXX", // Netherlands
    NP: '+977 98 12345678', // Nepal
    OM: '+968 9 123 4567', // Oman
    PE: '+51 9 1234567', // Peru
    PH: '+63 9XX 123 4567', // Philippines (XX denotes the second and third digits of the mobile prefix)
    PL: '+48 51 123 45 67', // Poland
    PS: '+970 XX XXX XXXX',
    QA: '+974 XX XXX XXX', // Qatar
    SA: '+966 5 1234 5678', // Saudi Arabia
    SI: '+386 31 234 567', // Slovenia
    TH: '+66 8 1234 5678', // Thailand
    PT: '+351-XX-XXX-XXXX', // Portugal
    TJ: '+992 XX XXX XXXX', // Tadjikistan
    TN: '+216 98 123 456', // 
    TR: '+90 5XX 123 4567', // Turkey (XX denotes the second and third digits of the mobile prefix)
    UA: '+38 050 123 4567', // Ukraine
    RO: '+40 XX XXXX XXXX', // Romania
    RS: '+381 11 123 4567', // Serbia
    UZ: '+998 93 123 4567', // Uzbekistan
    IT: '+39 XXXXXXXXXX', // Italy
    GR: '+30XXXXXXXXXX', // Greece
    LV: '+371XXXXXXXX', // Latvia
    CI: '+225 11 123 4567', // Ivory Coast
    BD: '+880 111 123 456', // Bangladesh
    XK: '+383 1234 5678', // Kosovo
    ZA: '+27 XX XXX XXXX' // 
};

var messageToLocalErrorMessage = {
    AL: 'Ju lutemi shkruani një numër telefoni të vlefshëm', // Albania (sq)
    IT: 'Inserisci un numero di telefono valido.', // Italy
    DZ: 'الرجاء إدخال رقم هاتف صالح', // (ar)
    QA: 'الرجاء إدخال رقم هاتف صالح', // (ar)
    PS: 'الرجاء إدخال رقم هاتف صالح', // (ar)
    LY: 'الرجاء إدخال رقم هاتف صالح', // (ar)
    KW: 'الرجاء إدخال رقم هاتف صالح', // (ar)
    JO: 'الرجاء إدخال رقم هاتف صالح', // (ar)
    GR: 'Εισαγάγετε έναν έγκυρο αριθμό τηλεφώνου.', // Greece
    LV: 'Please enter a valid phone number.', // Latvia
    GE: 'გთხოვთ შეიყვანოთ მოქმედი ტელეფონის ნომერი.', // Georgia
    LT: 'Įveskite galiojantį telefono numerį.', // Lithuania
    // MD: 'Введите корректный номер телефона', // Moldova
    MD: 'Vă rugăm să introduceți un număr de telefon valid', // Moldova
    KG: 'Жарактуу телефон номерин киргизиңиз', // // Kirghizstan
    // KZ: 'Введите корректный номер телефона', // Kazakhstan
    KZ: 'Жарамды телефон нөмірін енгізіңіз', // Kazakhstan
    AR: 'Por favor, introduzca el número de Teléfono correcto', // Argentina
    MK: 'Ве молиме внесете го точниот телефонски број', // Macedonia
    AZ: 'Zəhmət olmasa Düzgün telefon nömrəsini daxil edin', // Azerbaijan
    HU: 'Kérjük, adja meg a helyes telefonszámot',// Венгрия
    PL: 'Proszę podać poprawny numer telefonu', //Poland
    BG: 'Моля, въведете валиден телефонен номер', // Bulgaria
    BO: 'Por favor, introduzca el número de Teléfono correcto', // Bolivia
    CO: 'Por favor, introduzca el número de Teléfono correcto', // Colombia
    ES: 'Por favor, introduzca el número de Teléfono correcto', // Spain
    MX: 'Por favor, introduzca el número de Teléfono correcto', // Mexico
    CL: 'Por favor, introduzca el número de Teléfono correcto', // Chile
    KE: 'Tafadhali ingiza nambari halali ya simu', // Kenia (sw)
    AM: 'Խնդրում ենք մուտքագրել վավեր հեռախոսահամար', // Armenia
    HR: 'Unesite valjani telefonski broj', // Croatia
    RS: 'Unesite važeći telefonski broj', // Serbia
    ME: 'Unesite važeći telefonski broj', // Montenegro
    LT: 'Įveskite galiojantį telefono numerį', // Lithuania
    AM: 'Խնդրում ենք մուտքագրել վավեր հեռախոսահամար', // Armenia
    BD: 'একটি বৈধ ফোন নম্বর লিখুন', // Bangladesh
    TR: 'Lütfen geçerli bir telefon numarası girin', // Turkey
    PT: 'Por favor insira um número de telefone válido', // Portugal
    BA: 'Molimo unesite važeći broj telefona', // Bosnia
    CI: 'Veuillez entrer un numéro de téléphone valide', // (fr)
    BJ: 'Veuillez entrer un numéro de téléphone valide', // (fr)
    SI: 'Vnesite veljavno telefonsko številko', // Slovenia
    // UZ: 'Тўғри рақамни киритинг', // Uz
    UZ: 'Iltimos, yaroqli telefon raqamini kiriting', // Uz
    RO: 'Vă rugăm să introduceți un număr de telefon valid', // Romania
    XK: 'Ju lutemi shkruani një numër telefoni të vlefshëm', // Kosovo (sq),
    TN: 'Tafadhali ingiza nambari halali ya simu', // Tunis (sw)
    AO: 'Introduza um número de telefone válido', // Angola
    TJ: 'Лутфан рақами телефони дурустро ворид кунед', // Tadjikistan
    DE: 'Bitte geben Sie eine gültige Telefonnummer ein', // Germany
    NL: "Voer een geldig telefoonnummer in", // Netherlands
    DEFAULT: 'Please enter a valid phone number.', //DEFAULT
}

// document.addEventListener('DOMContentLoaded', function() {
//     var countrySelect = document.getElementById('country-code');
//     countrySelect.dispatchEvent(new Event('change'));
// });

var selectedCountry = document.getElementById('country-code').value.toUpperCase();

document.addEventListener('DOMContentLoaded', function() {
    var examplePhoneNumber = countryToExampleMobileNumber[selectedCountry];
    // Проверяем, существует ли элемент с id 'phone-example'
    var phoneExampleElement = document.getElementById('phone-example');

    if (phoneExampleElement) {
        // Если элемент существует, устанавливаем текст примера номера
        phoneExampleElement.textContent = examplePhoneNumber || '';
    }
    var phoneInput = document.querySelector('[name="phone"]'); // Замените 'phone' на ID вашего поля ввода

    if (phoneInput) {
        if (examplePhoneNumber) {
            phoneInput.placeholder = examplePhoneNumber;
            // } else {
            //     // Если нет примера номера, можно установить обычный placeholder
            //     phoneInput.placeholder = "+373 ......."; // Здесь устанавливается новый текст placeholder
        }
    }
    var countryCodeDisplay = document.getElementById('country-code-display');
    if (countryCodeDisplay) {
        countryCodeDisplay.textContent = '+' + libphonenumber.getCountryCallingCode(selectedCountry);
    }
});


document.addEventListener('DOMContentLoaded', function() {
    // Обрабатываем все формы с именем 'order_form'
    document.querySelectorAll('form[name="order_form"]').forEach(function(form) {
        // var selectedCountry = form.getElementById('country-code').value.toUpperCase();
        var examplePhoneNumber = countryToExampleMobileNumber[selectedCountry];

        // Устанавливаем текст примера номера
        var phoneExampleElement = form.querySelector('#phone-example');
        if (phoneExampleElement) {
            phoneExampleElement.textContent = examplePhoneNumber || '';
        }

        var phoneInput = form.querySelector('[name="phone"]');
        if (phoneInput && examplePhoneNumber) {
            phoneInput.placeholder = examplePhoneNumber;
        }

        var countryCodeDisplay = form.querySelector('#country-code-display');
        if (countryCodeDisplay) {
            countryCodeDisplay.textContent = '+' + libphonenumber.getCountryCallingCode(selectedCountry);
        }

        // Событие изменения для выбора страны
        // form.querySelector('[name="country-code"]').addEventListener('change', function() {
        //     var selectedCountry = this.value.toUpperCase();
        //     var examplePhoneNumber = countryToExampleMobileNumber[selectedCountry];
        //     phoneExampleElement.textContent = examplePhoneNumber || '';

        //     if (phoneInput) {
        //         phoneInput.placeholder = examplePhoneNumber || 'phone'; // Замените "phone" на нужный текст
        //     }

        //     countryCodeDisplay.textContent = '+' + libphonenumber.getCountryCallingCode(selectedCountry);
        // });

        // Обработчик отправки формы
        form.addEventListener('submit', function(event) {
            event.preventDefault();

            // var selectedCountry = form.querySelector('[name="country-code"]').value.toUpperCase();
            var phoneNumberInput = form.querySelector('[name="phone"]').value;
            var warningElement = form.querySelector('[name="warning"]');

            try {
                var phoneNumber = libphonenumber.parsePhoneNumber(phoneNumberInput, selectedCountry);
                if (!phoneNumber.isValid()) {
                    var localErrorMessage = messageToLocalErrorMessage[selectedCountry];
                    showErrorMessage(localErrorMessage != null ? localErrorMessage : messageToLocalErrorMessage["DEFAULT"], warningElement);
                    return;
                }
            } catch (error) {
                var localErrorMessage = messageToLocalErrorMessage[selectedCountry];
                showErrorMessage(localErrorMessage != null ? localErrorMessage : messageToLocalErrorMessage["DEFAULT"], warningElement);
                return;
            }

            form.querySelector('[name="phone"]').value = phoneNumber.number; 
            lockformbutton(form);
            form.submit();
        });
    });
});

function showErrorMessage(message, warningElement) {
    warningElement.textContent = message;
    warningElement.classList.add('error-animation');

    setTimeout(function() {
        warningElement.classList.remove('error-animation');
    }, 2000);
}

function lockformbutton(form) {
    var message = 'Please Wait...';
    var imageBase64 = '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';

    var submitButton = form.querySelector('button[type="submit"]');

    if (submitButton) {
        submitButton.disabled = true;
        var notification = document.createElement("div");
        notification.innerHTML = '<center><img src="data:image/png;base64,' + imageBase64 + '"><br>' + message + '</center>';
        submitButton.style.display = 'none';
        submitButton.parentNode.insertBefore(notification, submitButton.nextSibling);
    } else {
        console.error('Кнопка отправки не найдена');
    }
}
