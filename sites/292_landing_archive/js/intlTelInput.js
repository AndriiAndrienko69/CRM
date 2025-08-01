document.querySelectorAll("form.form").forEach(form => {
  const phoneInput = form.querySelector("input.phone");
  const submitButton = form.querySelector("button[type='submit']");

  const iti = window.intlTelInput(phoneInput, {
    initialCountry: "auto",
    geoIpLookup: function(callback) {
      fetch("https://ipapi.co/json")
          .then(res => res.json())
          .then(data => {
            callback(data.country_code?.toLowerCase() || "");
          })
          .catch(() => {
            callback("");
          });
    },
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

    Inputmask({ mask, showMaskOnHover: false }).mask(phoneInput);
  }

  phoneInput.addEventListener("countrychange", () => {
    setTimeout(() => {
      setMask();
      validatePhone();
    }, 300);
  });

  // Початкове встановлення маски після завантаження сторінки
  window.addEventListener("load", () => setTimeout(setMask, 500));

  phoneInput.addEventListener("countrychange", () => {
    const country = iti.getSelectedCountryData();
    if (country.iso2 === "ua") {
      phoneInput.placeholder = "67 123 4567";
    }
  });

  function validatePhone() {
    if (!iti.isValidNumber()) {
      phoneInput.setCustomValidity("Please enter a valid phone number.");
      submitButton.disabled = true;
    } else {
      phoneInput.setCustomValidity("");
      submitButton.disabled = false;
    }
  }

  phoneInput.addEventListener("input", validatePhone);

  form.addEventListener("submit", function(e) {
    if (!iti.isValidNumber()) {
      phoneInput.setCustomValidity("Please enter a valid phone number.");
      e.preventDefault();
      return;
    } else {
      phoneInput.setCustomValidity("");
    }

    // Підмінюємо значення інпута на міжнародний номер без пробілів
    phoneInput.value = iti.getNumber(); // наприклад "+380671234567"
  });
});
