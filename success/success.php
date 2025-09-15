<?php
session_start();
$lead  = $_SESSION['lead'] ?? null;
$name  = htmlspecialchars($lead['receive']['name']  ?? ($_GET['name']  ?? ''), ENT_QUOTES, 'UTF-8');
$phone = htmlspecialchars($lead['receive']['phone'] ?? ($_GET['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <title>Köszönjük</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
     <style>
        body {
            margin: 0;
            font-family: Roboto, sans-serif;
            font-weight: 300;
            color: #141011;
        }

        #particles-js {
            position: fixed;
            width: 100%;
            height: 100%;
            background-color: #f2f2f2;
            z-index: 1;
        }

        #wrapper {
            position: relative;
            width: 100vw;
            height: 100vh;
        }

        #content {
            position: absolute;
            top: 10%;
            bottom: 0;
            left: 0;
            right: 0;
            max-width: 520px;
            width: 100%;
            margin: auto;
            z-index: 10;
            text-align: center;
        }

        .success-page-header {
            background: rgba(255, 255, 255, 0.95);
            padding: 39px 0;
            box-shadow: 0px 0px 80px rgba(223, 223, 223, 0.4);
        }

        h2 {
            font-size: 24px;
            margin: 20px 0 5px;
            font-weight: 400;
        }

        h3 {
            font-size: 16px;
            margin: 0;
            font-weight: 400;
        }

        hr {
            background-color: #e2e2e2;
            height: 1px;
            border: none;
            margin: 32px 0;
        }

        .success-page__text {
            font-size: 24px;
            font-weight: 500;
            line-height: 30px;
            padding: 0 50px;
            margin: 0;
        }

        form {
            padding: 15px;
            width: 80%;
            margin: 0 auto;
        }

        .form-edit {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .form-edit input {
            padding: 14px 18px;
            font-size: 20px;
            width: 100%;
            border: 1px solid #d5d5d5;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 2px 12px 0 rgba(35, 115, 48, 0.08), 0 1.5px 8px 0 rgba(30, 30, 30, 0.04);
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
            text-align: center;
            display: block;
            box-sizing: border-box;
        }

        .form-edit input:focus {
            border-color: #64aa75;
            box-shadow: 0 4px 18px 0 rgba(100, 170, 117, 0.15), 0 1.5px 8px 0 rgba(30, 30, 30, 0.04);
            background: #f7fff9;
        }

        .form-edit button {
            padding: 13px 26px;
            font-size: 17px;
            background-color: #64aa75;
            color: white;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            margin-top: 18px;
            box-shadow: 0 3px 16px 0 rgba(100, 170, 117, 0.15);
            transition: background 0.2s, box-shadow 0.2s;
            width: 100%;
            display: block;
            box-sizing: border-box;
        }

        .form-edit button:hover {
            background-color: #579c67;
            box-shadow: 0 5px 20px 0 rgba(100, 170, 117, 0.22);
        }

        .success_icon {
            animation: twist 0.6s ease-out;
        }

        @keyframes twist {
            0% {
                transform: scale(0);
            }

            60% {
                transform: scale(1.2);
            }

            70% {
                transform: scale(0.9);
            }

            85% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
        }

        .checkmark-success {
            display: none;
            justify-content: center;
            align-items: center;
            margin: 30px auto 0;
        }

        .checkmark-success.visible {
            display: flex;
        }

        .circle-bg {
            width: 80px;
            height: 80px;
            background: #64aa75;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: auto;
            animation: popIn 0.5s;
            box-shadow: 0 4px 20px 0 rgba(100, 170, 117, 0.21);
        }

        @keyframes popIn {
            0% {
                transform: scale(0);
            }

            80% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
        }

        .checkmark {
            width: 40px;
            height: 40px;
            display: block;
        }

        .checkmark path {
            stroke: #fff;
            stroke-width: 5;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
        }

        .btn-block {
            display: flex;
            gap: 10px;
            align-items: stretch;
            margin-top: 10px;
        }

        @media screen and (max-width: 475px) {
            #content {
                width: 90%;
            }

            .success-page__text {
                padding: 0 10px;
                font-size: 22px;
            }

            .form-edit input {
                width: 100%;
            }

           

            .btn-block {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: stretch;
            margin-top: 10px;
        }
        }

        .form-edit .same-btn {
            padding: 13px 26px;
            font-size: 17px;
            background-color: #64aa75;
            color: white;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            margin-top: 18px;
            box-shadow: 0 3px 16px 0 rgba(100, 170, 117, 0.15);
            transition: background 0.2s, box-shadow 0.2s;
            width: 100%;
            display: block;
        }

        /* Buttons container width aligned with inputs */
        .form-edit > div {
            width: 100%;
            margin: 0 auto;
        }

        .form-edit .same-btn:hover {
            background-color: #579c67;
            box-shadow: 0 5px 20px 0 rgba(100, 170, 117, 0.22);
        }
    </style>
    <script src="https://cdn.tear1.media/successPixel.js" defer></script>
</head>

<body>
    <div id="particles-js"></div>
    <div id="wrapper">
        <div id="content">
            <div class="success-page-header">
                <div class="success_icon">
                    <svg width="54" height="40" viewBox="0 0 54 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M54 5.88L19.92 40L0 20.06L5.87 14.18L19.91 28.24L48.13 0L54 5.88Z" fill="#F1A900" />
                    </svg>
                </div>
                <h2 id="thanks">Köszönjük a rendelését!</h2>
                <h3 id="contact">Hamarosan felvesszük Önnel a kapcsolatot.</h3>
                <hr>

                <p class="success-page__text" id="confirm_text">Kérjük, erősítse meg vagy frissítse adatait:</p>

                <form class="form-edit" id="update-form" method="post" action="api.php?mode=update">
                    <input type="text" name="name" value="<?= $name ?>" placeholder="Neve" required
                        id="name_input"><br>
                    <input type="tel" name="phone" value="<?= $phone ?>" placeholder="Telefonszáma" required
                        id="phone_input"><br>

                    <div class="btn-block">
                        <button type="submit" id="update_btn">Frissítés</button>
                        <button type="button" id="confirm-ok-btn" class="same-btn">Minden rendben</button>
                    </div>
                </form>
                <div class="checkmark-success" id="checkmark-success">
                    <div class="circle-bg">
                        <svg class="checkmark" viewBox="0 0 40 40">
                            <path d="M10 21 L18 29 L30 13"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- scripts -->
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    <script>
        // ==== Translations ====
        const translations = {
            en: {
                title: "Thank you",
                thanks: "Thanks for your order!",
                contact: "We will contact you shortly.",
                confirm_text: "Please confirm or update your info:",
                name_placeholder: "Your name",
                phone_placeholder: "Your phone",
                update: "Update",
                correct: "Everything is correct",
                update_error: "An error occurred while updating. Please try again."
            },
            it: {
                title: "Grazie",
                thanks: "Grazie per il tuo ordine!",
                contact: "Ti contatteremo a breve.",
                confirm_text: "Conferma o aggiorna le tue informazioni:",
                name_placeholder: "Il tuo nome",
                phone_placeholder: "Il tuo telefono",
                update: "Aggiorna",
                correct: "Tutto corretto",
                update_error: "Si è verificato un errore durante l'aggiornamento. Riprova."
            },
            pt: {
                title: "Obrigado",
                thanks: "Obrigado pela sua encomenda!",
                contact: "Entraremos em contacto em breve.",
                confirm_text: "Por favor, confirme ou atualize os seus dados:",
                name_placeholder: "O seu nome",
                phone_placeholder: "O seu telefone",
                update: "Atualizar",
                correct: "Está tudo correto",
                update_error: "Ocorreu um erro ao atualizar. Tente novamente."
            },
            nl: {
                title: "Dank u",
                thanks: "Bedankt voor uw bestelling!",
                contact: "We nemen binnenkort contact met u op.",
                confirm_text: "Bevestig of werk uw gegevens bij:",
                name_placeholder: "Uw naam",
                phone_placeholder: "Uw telefoon",
                update: "Bijwerken",
                correct: "Alles is correct",
                update_error: "Er is een fout opgetreden bij het bijwerken. Probeer het opnieuw."
            },
            cs: {
                title: "Děkujeme",
                thanks: "Děkujeme za vaši objednávku!",
                contact: "Brzy vás budeme kontaktovat.",
                confirm_text: "Potvrďte nebo aktualizujte své údaje:",
                name_placeholder: "Vaše jméno",
                phone_placeholder: "Váš telefon",
                update: "Aktualizovat",
                correct: "Vše je správně",
                update_error: "Při aktualizaci došlo k chybě. Zkuste to znovu."
            },
            sk: {
                title: "Ďakujeme",
                thanks: "Ďakujeme za vašu objednávku!",
                contact: "Čoskoro vás budeme kontaktovať.",
                confirm_text: "Potvrďte alebo aktualizujte svoje údaje:",
                name_placeholder: "Vaše meno",
                phone_placeholder: "Váš telefón",
                update: "Aktualizovať",
                correct: "Všetko je správne",
                update_error: "Pri aktualizácii došlo k chybe. Skúste to znova."
            },
            sl: {
                title: "Hvala",
                thanks: "Hvala za vaše naročilo!",
                contact: "Kmalu vas bomo kontaktirali.",
                confirm_text: "Potrdite ali posodobite svoje podatke:",
                name_placeholder: "Vaše ime",
                phone_placeholder: "Vaša telefonska številka",
                update: "Posodobi",
                correct: "Vse je pravilno",
                update_error: "Pri posodobitvi je prišlo do napake. Poskusite znova."
            },
            hr: {
                title: "Hvala",
                thanks: "Hvala na vašoj narudžbi!",
                contact: "Uskoro ćemo vas kontaktirati.",
                confirm_text: "Potvrdite ili ažurirajte svoje podatke:",
                name_placeholder: "Vaše ime",
                phone_placeholder: "Vaš telefon",
                update: "Ažuriraj",
                correct: "Sve je ispravno",
                update_error: "Došlo je do pogreške pri ažuriranju. Pokušajte ponovno."
            },
            sr: {
                title: "Hvala",
                thanks: "Hvala na vašoj porudžbini!",
                contact: "Uskoro ćemo vas kontaktirati.",
                confirm_text: "Potvrdite ili ažurirajte svoje podatke:",
                name_placeholder: "Vaše ime",
                phone_placeholder: "Vaš telefon",
                update: "Ažuriraj",
                correct: "Sve je tačno",
                update_error: "Došlo je do greške pri ažuriranju. Pokušajte ponovo."
            },
            bs: {
                title: "Hvala",
                thanks: "Hvala na vašoj narudžbi!",
                contact: "Uskoro ćemo vas kontaktirati.",
                confirm_text: "Potvrdite ili ažurirajte svoje podatke:",
                name_placeholder: "Vaše ime",
                phone_placeholder: "Vaš telefon",
                update: "Ažuriraj",
                correct: "Sve je tačno",
                update_error: "Došlo je do greške prilikom ažuriranja. Pokušajte ponovo."
            },
            ro: {
                title: "Mulțumim",
                thanks: "Vă mulțumim pentru comandă!",
                contact: "Vă vom contacta în curând.",
                confirm_text: "Vă rugăm să confirmați sau să vă actualizați datele:",
                name_placeholder: "Numele dvs.",
                phone_placeholder: "Telefonul dvs.",
                update: "Actualizați",
                correct: "Totul este corect",
                update_error: "A apărut o eroare la actualizare. Încercați din nou."
            },
            el: {
                title: "Ευχαριστούμε",
                thanks: "Σας ευχαριστούμε για την παραγγελία σας!",
                contact: "Θα επικοινωνήσουμε μαζί σας σύντομα.",
                confirm_text: "Παρακαλούμε επιβεβαιώστε ή ενημερώστε τα στοιχεία σας:",
                name_placeholder: "Το όνομά σας",
                phone_placeholder: "Το τηλέφωνό σας",
                update: "Ενημέρωση",
                correct: "Όλα είναι σωστά",
                update_error: "Παρουσιάστηκε σφάλμα κατά την ενημέρωση. Δοκιμάστε ξανά."
            },
            fi: {
                title: "Kiitos",
                thanks: "Kiitos tilauksestasi!",
                contact: "Otamme sinuun pian yhteyttä.",
                confirm_text: "Vahvista tai päivitä tietosi:",
                name_placeholder: "Nimesi",
                phone_placeholder: "Puhelimesi",
                update: "Päivitä",
                correct: "Kaikki on oikein",
                update_error: "Päivityksessä tapahtui virhe. Yritä uudelleen."
            },
            sv: {
                title: "Tack",
                thanks: "Tack för din beställning!",
                contact: "Vi kontaktar dig inom kort.",
                confirm_text: "Bekräfta eller uppdatera din information:",
                name_placeholder: "Ditt namn",
                phone_placeholder: "Din telefon",
                update: "Uppdatera",
                correct: "Allt stämmer",
                update_error: "Ett fel uppstod vid uppdatering. Försök igen."
            },
            da: {
                title: "Tak",
                thanks: "Tak for din ordre!",
                contact: "Vi kontakter dig snarest.",
                confirm_text: "Bekræft eller opdater dine oplysninger:",
                name_placeholder: "Dit navn",
                phone_placeholder: "Din telefon",
                update: "Opdater",
                correct: "Alt er korrekt",
                update_error: "Der opstod en fejl under opdateringen. Prøv igen."
            },
            no: {
                title: "Takk",
                thanks: "Takk for bestillingen!",
                contact: "Vi kontakter deg snart.",
                confirm_text: "Bekreft eller oppdater informasjonen din:",
                name_placeholder: "Navnet ditt",
                phone_placeholder: "Telefonen din",
                update: "Oppdater",
                correct: "Alt er riktig",
                update_error: "Det oppsto en feil under oppdateringen. Prøv igjen."
            },
            is: {
                title: "Takk",
                thanks: "Takk fyrir pöntunina!",
                contact: "Við höfum samband fljótlega.",
                confirm_text: "Staðfestu eða uppfærðu upplýsingarnar þínar:",
                name_placeholder: "Nafnið þitt",
                phone_placeholder: "Síminn þinn",
                update: "Uppfæra",
                correct: "Allt er rétt",
                update_error: "Villa kom upp við uppfærslu. Reyndu aftur."
            },
            et: {
                title: "Aitäh",
                thanks: "Täname tellimuse eest!",
                contact: "Võtame teiega peagi ühendust.",
                confirm_text: "Palun kinnitage või värskendage oma andmeid:",
                name_placeholder: "Teie nimi",
                phone_placeholder: "Teie telefon",
                update: "Värskenda",
                correct: "Kõik on õige",
                update_error: "Värskendamisel tekkis viga. Palun proovige uuesti."
            },
            lv: {
                title: "Paldies",
                thanks: "Paldies par pasūtījumu!",
                contact: "Mēs ar jums drīzumā sazināsimies.",
                confirm_text: "Lūdzu, apstipriniet vai atjauniniet savu informāciju:",
                name_placeholder: "Jūsu vārds",
                phone_placeholder: "Jūsu tālrunis",
                update: "Atjaunināt",
                correct: "Viss ir pareizi",
                update_error: "Atjauninot radās kļūda. Lūdzu, mēģiniet vēlreiz."
            },
            lt: {
                title: "Ačiū",
                thanks: "Ačiū už jūsų užsakymą!",
                contact: "Netrukus su jumis susisieksime.",
                confirm_text: "Patvirtinkite arba atnaujinkite savo informaciją:",
                name_placeholder: "Jūsų vardas",
                phone_placeholder: "Jūsų telefonas",
                update: "Atnaujinti",
                correct: "Viskas teisinga",
                update_error: "Atnaujinant įvyko klaida. Bandykite dar kartą."
            },
            ga: {
                title: "Go raibh maith agat",
                thanks: "Go raibh maith agat as do ordú!",
                contact: "Déanfar teagmháil leat go luath.",
                confirm_text: "Deimhnigh nó nuashonraigh do chuid faisnéise le do thoil:",
                name_placeholder: "D'ainm",
                phone_placeholder: "Do ghuthán",
                update: "Nuashonraigh",
                correct: "Tá gach rud ceart",
                update_error: "Tharla earráid le linn an nuashonraithe. Déan iarracht arís."
            },
            mt: {
                title: "Grazzi",
                thanks: "Grazzi talli xtrajt!",
                contact: "Aħna nikkuntattjawk dalwaqt.",
                confirm_text: "Jekk jogħġbok ikkonferma jew aġġorna l-informazzjoni tiegħek:",
                name_placeholder: "Isemek",
                phone_placeholder: "It-telefon tiegħek",
                update: "Aġġorna",
                correct: "Kollox korrett",
                update_error: "Seħħ żball waqt l-aġġornament. Erġa' pprova."
            },
            uk: {
                title: "Дякуємо",
                thanks: "Дякуємо за замовлення!",
                contact: "Ми зв’яжемося з вами найближчим часом.",
                confirm_text: "Будь ласка, підтвердіть або оновіть свої дані:",
                name_placeholder: "Ваше ім'я",
                phone_placeholder: "Ваш телефон",
                update: "Оновити",
                correct: "Все вірно",
                update_error: "Сталася помилка при оновленні. Спробуйте ще раз."
            },
            ru: {
                title: "Спасибо",
                thanks: "Спасибо за заказ!",
                contact: "Мы свяжемся с вами в ближайшее время.",
                confirm_text: "Пожалуйста, подтвердите или обновите свои данные:",
                name_placeholder: "Ваше имя",
                phone_placeholder: "Ваш телефон",
                update: "Обновить",
                correct: "Всё верно",
                update_error: "Произошла ошибка при обновлении. Попробуйте еще раз."
            },
            be: {
                title: "Дзякуй",
                thanks: "Дзякуй за ваш заказ!",
                contact: "Мы неўзабаве звяжамся з вамі.",
                confirm_text: "Калі ласка, пацвердзіце або абнавіце вашу інфармацыю:",
                name_placeholder: "Ваша імя",
                phone_placeholder: "Ваш тэлефон",
                update: "Абнавіць",
                correct: "Усё правільна",
                update_error: "Падчас абнаўлення адбылася памылка. Калі ласка, паспрабуйце яшчэ раз."
            },
            pl: {
                title: "Dziękujemy",
                thanks: "Dziękujemy za zamówienie!",
                contact: "Skontaktujemy się z Tobą wkrótce.",
                confirm_text: "Proszę potwierdzić lub zaktualizować swoje dane:",
                name_placeholder: "Twoje imię",
                phone_placeholder: "Twój telefon",
                update: "Aktualizuj",
                correct: "Wszystko się zgadza",
                update_error: "Wystąpił błąd podczas aktualizacji. Spróbuj ponownie."
            },
            es: {
                title: "Gracias",
                thanks: "¡Gracias por su pedido!",
                contact: "Nos pondremos en contacto con usted en breve.",
                confirm_text: "Por favor confirme o actualice su información:",
                name_placeholder: "Su nombre",
                phone_placeholder: "Su teléfono",
                update: "Actualizar",
                correct: "Todo es correcto",
                update_error: "Ocurrió un error al actualizar. Inténtelo de nuevo."
            },
            de: {
                title: "Danke",
                thanks: "Vielen Dank für Ihre Bestellung!",
                contact: "Wir werden Sie in Kürze kontaktieren.",
                confirm_text: "Bitte bestätigen oder aktualisieren Sie Ihre Daten:",
                name_placeholder: "Ihr Name",
                phone_placeholder: "Ihre Telefonnummer",
                update: "Aktualisieren",
                correct: "Alles korrekt",
                update_error: "Beim Aktualisieren ist ein Fehler aufgetreten. Bitte versuchen Sie es erneut."
            },
            fr: {
                title: "Merci",
                thanks: "Merci pour votre commande!",
                contact: "Nous vous contacterons sous peu.",
                confirm_text: "Veuillez confirmer ou mettre à jour vos informations :",
                name_placeholder: "Votre nom",
                phone_placeholder: "Votre téléphone",
                update: "Mettre à jour",
                correct: "Tout est correct",
                update_error: "Une erreur s'est produite lors de la mise à jour. Veuillez réessayer."
            },
            hu: {
                title: "Köszönjük",
                thanks: "Köszönjük a rendelését!",
                contact: "Hamarosan felvesszük Önnel a kapcsolatot.",
                confirm_text: "Kérjük, erősítse meg vagy frissítse adatait:",
                name_placeholder: "Neve",
                phone_placeholder: "Telefonszáma",
                update: "Frissítés",
                correct: "Minden rendben",
                update_error: "Hiba történt a frissítés során. Kérjük, próbálja újra."
            },
            dz: {
                title: "شكرا",
                thanks: "شكرا على طلبك!",
                contact: "راح نتواصلو معاك قريبا.",
                confirm_text: "تأكد ولا حدّث معلوماتك:",
                name_placeholder: "اسمك",
                phone_placeholder: "نمرة تاعك",
                update: "حدّث",
                correct: "كلشي صحيح",
                update_error: "صرا مشكل كي كنا نحدّثو. عاود المحاولة."
            },
            bg: {
				title: "Благодарим ви",
				thanks: "Благодарим ви за поръчката!",
				contact: "Ще се свържем с вас скоро.",
				confirm_text: "Моля, потвърдете или актуализирайте вашата информация:",
				name_placeholder: "Вашето име",
				phone_placeholder: "Вашият телефон",
				update: "Актуализирай",
				correct: "Всичко е правилно",
				update_error: "Възникна грешка при актуализирането. Моля, опитайте отново."
			},
            mk: {
                title: "Ви благодариме",
                thanks: "Ви благодариме за нарачката!",
                contact: "Ќе ве контактираме наскоро.",
                confirm_text: "Ве молиме потврдете или ажурирајте ги вашите податоци:",
                name_placeholder: "Вашето име",
                phone_placeholder: "Вашиот телефон",
                update: "Ажурирај",
                correct: "Сè е точно",
                update_error: "Настана грешка при ажурирањето. Обидете се повторно."
            },
            sq: {
                title: "Faleminderit",
                thanks: "Faleminderit për porosinë!",
                contact: "Do t'ju kontaktojmë së shpejti.",
                confirm_text: "Ju lutemi, konfirmoni ose përditësoni të dhënat tuaja:",
                name_placeholder: "Emri juaj",
                phone_placeholder: "Telefoni juaj",
                update: "Përditëso",
                correct: "Çdo gjë është e saktë",
                update_error: "Ndodhi një gabim gjatë përditësimit. Ju lutemi provoni përsëri."
            },
            eu: {
                title: "Eskerrik asko",
                thanks: "Eskerrik asko zure eskaerarengatik!",
                contact: "Laster jarriko gara zurekin harremanetan.",
                confirm_text: "Mesedez, berretsi edo eguneratu zure informazioa:",
                name_placeholder: "Zure izena",
                phone_placeholder: "Zure telefonoa",
                update: "Eguneratu",
                correct: "Dena zuzena da",
                update_error: "Eguneratzean errore bat gertatu da. Saiatu berriro."
            },
            ca: {
                title: "Gràcies",
                thanks: "Gràcies per la teva comanda!",
                contact: "Ens posarem en contacte amb tu aviat.",
                confirm_text: "Confirma o actualitza la teva informació:",
                name_placeholder: "El teu nom",
                phone_placeholder: "El teu telèfon",
                update: "Actualitza",
                correct: "Tot és correcte",
                update_error: "S'ha produït un error en actualitzar. Torna-ho a provar."
            },
            gl: {
                title: "Grazas",
                thanks: "Grazas polo teu pedido!",
                contact: "Poremonos en contacto contigo en breve.",
                confirm_text: "Confirma ou actualiza a túa información:",
                name_placeholder: "O teu nome",
                phone_placeholder: "O teu teléfono",
                update: "Actualizar",
                correct: "Todo é correcto",
                update_error: "Produciuse un erro ao actualizar. Téntao de novo."
            },
            tr: {
                title: "Teşekkürler",
                thanks: "Siparişiniz için teşekkürler!",
                contact: "Kısa süre içinde sizinle iletişime geçeceğiz.",
                confirm_text: "Lütfen bilgilerinizi doğrulayın veya güncelleyin:",
                name_placeholder: "Adınız",
                phone_placeholder: "Telefonunuz",
                update: "Güncelle",
                correct: "Her şey doğru",
                update_error: "Güncelleme sırasında bir hata oluştu. Lütfen tekrar deneyin."
            }
        };

        // Read language from <html lang="..."> instead of IP API
        function getLangFromHtml() {
            const raw = (document.documentElement.getAttribute('lang') || '').trim().toLowerCase();
            if (!raw) return 'en';
            // Prefer exact match, else fall back to base subtag (e.g., "pt-BR" -> "pt")
            if (translations[raw]) return raw;
            const base = raw.split('-')[0];
            return translations[base] ? base : 'en';
        }

        function applyTranslation(lang) {
            const t = translations[lang] || translations.en;

            // Update document title
            document.title = t.title || (translations.en && translations.en.title) || 'Thank you';

            const setText = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.textContent = text;
            };
            const setPlaceholder = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.placeholder = text;
            };

            setText("thanks", t.thanks);
            setText("contact", t.contact);
            setText("confirm_text", t.confirm_text);
            setPlaceholder("name_input", t.name_placeholder);
            setPlaceholder("phone_input", t.phone_placeholder);
            setText("update_btn", t.update);
            setText("confirm-ok-btn", t.correct);
            window.update_error_text = t.update_error;
        }

        // particles.js
        particlesJS("particles-js", {
            particles: {
                number: { value: 50, density: { enable: true, value_area: 800 } },
                color: { value: "#739c3e" },
                shape: { type: "circle", stroke: { width: 0, color: "#000000" }, polygon: { nb_sides: 5 } },
                opacity: { value: 0.5, random: true },
                size: { value: 10, random: true },
                move: { enable: true, speed: 0.5, direction: "bottom", straight: false, out_mode: "out" }
            },
            interactivity: {
                detect_on: "canvas",
                events: { onhover: { enable: true, mode: "bubble" }, onclick: { enable: true, mode: "repulse" }, resize: true },
                modes: { bubble: { distance: 400, size: 4, duration: 0.3, opacity: 1, speed: 3 }, repulse: { distance: 200, duration: 0.4 } }
            },
            retina_detect: true
        });

        // Form logic
        document.addEventListener("DOMContentLoaded", function () {
            // Apply translation based on HTML lang attribute
            applyTranslation(getLangFromHtml());

            const form = document.getElementById('update-form');
            const nameEl = document.getElementById('name_input');
            const phoneEl = document.getElementById('phone_input');
            const updateBtn = document.getElementById('update_btn');

            const showSuccess = () => {
                if (form) form.style.display = 'none';
                const success = document.getElementById('checkmark-success');
                if (success) success.classList.add('visible');
            };

            if (updateBtn && form && nameEl && phoneEl) {
                // Click handler to bypass native validation if nothing changed
                updateBtn.addEventListener('click', function (e) {
                    const unchanged =
                        nameEl.value.trim() === nameEl.defaultValue.trim() &&
                        phoneEl.value.trim() === phoneEl.defaultValue.trim();

                    if (unchanged) {
                        e.preventDefault(); // Don't submit, just show success
                        showSuccess();
                    }
                });
            }

            if (form && nameEl && phoneEl) {
                // Submit handler for cases when there ARE changes (or Enter pressed)
                form.addEventListener('submit', async function (e) {
                    e.preventDefault();

                    const unchanged =
                        nameEl.value.trim() === nameEl.defaultValue.trim() &&
                        phoneEl.value.trim() === phoneEl.defaultValue.trim();

                    if (unchanged) {
                        // Safety net if submit happens without click handler (e.g., Enter key)
                        showSuccess();
                        return;
                    }

                    try {
                        const formData = new FormData(form);
                        const response = await fetch(form.action, { method: 'POST', body: formData });
                        // Optionally check response.ok if needed
                        showSuccess();
                    } catch (err) {
                        alert(window.update_error_text || 'Error!');
                    }
                });
            }

            const confirmOkBtn = document.getElementById('confirm-ok-btn');
            if (confirmOkBtn) {
                confirmOkBtn.addEventListener('click', function () {
                    showSuccess();
                });
            }
        });
    </script>
</body>

</html>