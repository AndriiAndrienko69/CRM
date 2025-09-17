console.log("automask entrypoint")

const { Mask, MaskInput } = Maska

const countries = {
    // 'de': { 'mask': '+49 (###) ###-####', 'invalid': 'Bitte geben Sie eine gültige Nummer ein' },
    'lv': { 'mask': '+371 ####-####',      'invalid': 'Lūdzu, ievadiet derīgu numuru' },
    'ee': { 'mask': '+372 ####-####',      'invalid': 'Palun sisestage kehtiv number' },
    'at': { 'mask': '+43 (0)### ###-####', 'invalid': 'Bitte geben Sie eine gültige Nummer ein' },
    'gb': { 'mask': '+44 #### ######',     'invalid': 'Please enter a valid number' },
    'ge': { 'mask': '+995 ### ######',     'invalid': 'გთხოვთ შეიყვანოთ სწორი ნომერი' },
    'il': { 'mask': '+972 #-###-####',     'invalid': 'נא להזין מספר חוקי' },
    'es': { 'mask': '+34 ### ### ###',     'invalid': 'Por favor, introduzca un número válido' },
    'it': { 'mask': '+39 ### ### ####',    'invalid': 'Si prega di inserire un numero valido' },
    'lt': { 'mask': '+370 ####-####',      'invalid': 'Prašome įvesti galiojantį numerį' },
    'pl': { 'mask': '+48 ###-###-###',     'invalid': 'Proszę podać prawidłowy numer' },
    'pt': { 'mask': '+351 ### ### ###',    'invalid': 'Por favor, insira um número válido' },
    'ru': { 'mask': '+7 (###) ###-##-##',  'invalid': 'Пожалуйста, введите корректный номер' },
    'us': { 'mask': '+1 (###) ###-####',   'invalid': 'Please enter a valid number' },
    'ua': { 'mask': '+38 (0##) ###-##-##', 'invalid': 'Введіть коректний номер' },
    'cz': { 'mask': '+420 ### ### ###',    'invalid': 'Prosím, zadejte platné číslo' },
    'sk': { 'mask': '+421 ### ### ###',    'invalid': 'Prosím, zadajte platné číslo' },
    'bg': { 'mask': '+359 ### ######',     'invalid': 'Моля, въведете валиден номер' },
    'hu': { 'mask': '+36 ### ### ####',    'invalid': 'Kérjük, adjon meg egy érvényes számot' },
    'gr': { 'mask': '+30 ### ### ####',    'invalid': 'Παρακαλώ εισάγετε έναν έγκυρο αριθμό' },
    'ro': { 'mask': '+40 ### ### ####',    'invalid': 'Vă rugăm să introduceți un număr valid' },
    'hr': { 'mask': '+385 ### ### ###',    'invalid': 'Molimo unesite važeći broj' },
    'kg': { 'mask': '+996 ### ######',     'invalid': 'Сураныч, туура номерди киргизиңиз' },
    'am': { 'mask': '+374 (##) ###-###',   'invalid': 'Մուտքագրեք վավեր հեռախոսահամար' }, // Арменія
    'ph': { 'mask': '+63 9## ### ####',    'invalid': 'Mangyaring maglagay ng wastong numero' },
    'mx': { 'mask': '+52 ### ### ####',    'invalid': 'Por favor, introduzca un número válido' }
    //'rs': { 'mask': '+381 ## ### ####', 'invalid': 'Молимо вас унесите исправан број.'}
};

const scriptSrc = Array.prototype.slice.call(document.scripts).filter(s => s.src.search('automask.js') > -1)[0]['src'];

// Створення об'єкта URL для зручного доступу до параметрів
const url = new URL(scriptSrc);
const country = url.searchParams.get('country');

function v(mask) {
  return (value) => {
    
  };
}

document.addEventListener('DOMContentLoaded', () => {
    console.log("load end")

    let inputs = document.querySelectorAll("input[name='phone']");
    if (countries[country] != undefined)
        for (let input of inputs) {
            input.setAttribute('placeholder', countries[country].mask)
            new MaskInput(input, {
                mask: (countries[country].mask),
                onMaska: (detail) => {
                    input.setCustomValidity(detail.completed ? '' : countries[country].invalid)
                }
            })
        }

})
