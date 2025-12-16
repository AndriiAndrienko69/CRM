<!DOCTYPE html>
<html lang="ru">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta name="robots" content="noindex,nofollow" />
		<title>USD</title>
		<link rel="stylesheet" type="text/css" href="css/thank.css" />
		<link rel="icon" href="images-files/favicon.ico" type="image/png" />

		<style>
			html,
body {
    overflow: hidden;
}

.thank_page_main {
    color: white;
    -webkit-background-size: cover;
    -moz-background-size: cover;
    -o-background-size: cover;
    background-size: cover;
    z-index: -1;
    font-family: 'Open Sans', sans-serif;
}

.thank_page_wrap {
    position: absolute;
    top: 55%;
    left: 50%;
    margin: 0 -50% 0 0;
    transform: translate(-50%, -50%);
    padding: 10px 15px 18px 15px;
}

.thank_page_body {
    opacity: 0.7;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: #000;
}

.thank_logo {
    display: none;
    width: 70px;
    margin: 30px auto;
}

.title_message,
.sub_title_message {
    font-size: 1.5em;
    margin: 1em 0;
    font-style: normal;
    font-weight: bold;
    text-align: center;
}

.sub_title_message {
    margin: 0 0 10px 0;
    text-align: center;
}

.message {
    margin-top: 30px;
    margin-bottom: 0;
    font-size: 1.2em;
    text-align: center;
    font-weight: 300;
    line-height: 1.4;
}

/*==== Counter ====================*/

/*---MAIN DARK THEME---*/
:root {
    --header-bg: #1f1f1f;
    --main-bg: #232323;
    --main-heading-color: #ffffff;
    --text-color: #c8c8c8;
}

/*---DARK BLUE THEME---*/
/* :root {
--header-bg: #0A0721;
  --main-bg: #110E2B;
  --main-heading-color: #FFFFFF;
  --text-color: #C8C8C8;
} */

/*---LIGHT THEME---*/
/* :root {
--header-bg: #F8F8F8;
  --main-bg: #F8F8F8;
  --main-heading-color: #222222;
  --text-color: #484848;
} */

.counter-wrapper {
    max-width: 390px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 20px auto 0;
}

.numbers-wrapper {
    text-align: center;
    font-family: 'Poppins', sans-serif;
}

.numbers-block-outer {
    width: 100px;
    height: 100px;
    padding: 1px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    /* background: -webkit-linear-gradient(#FEE874, #E9AE4B); */
    background: #fff;
    margin-bottom: 8px;
}

.numbers-block-inner {
    width: 100%;
    height: 100%;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--main-bg);
}

.current-number {
    /* background: -webkit-linear-gradient(#FEE874, #E9AE4B); */
    background: #fff;
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 600;
    font-size: 48px;
}

.time-measure {
    color: var(--text-color);
    font-size: 18px;
    line-height: 27px;
}

@media (max-width: 768px) {
    .counter-wrapper {
        max-width: 320px;
        /* margin-top: 2.5rem; */
    }

    .numbers-block-outer {
        width: 85px;
        height: 85px;
    }

    .current-number {
        font-size: 40px;
    }

    .time-measure {
        font-size: 16px;
        line-height: 24px;
    }
}

@media (max-width: 576px) {
    .counter-wrapper {
        margin: 1rem auto 0 auto;
    }

    .numbers-block-outer {
        width: 72px;
        height: 72px;
    }

    .current-number {
        font-size: 32px;
    }

    .time-measure {
        font-size: 14px;
        line-height: 21px;
    }
}

		</style>

	</head>

	<body class="thank_page_main">
		<div class="thank_page_body">
			<img class="thank_logo" src="images-files/logo.png" alt="logo" />
			<div class="thank_page_wrap">
				<p class="sub_title_message">Вашу заявку принято!</p>
				<p class="message">
					После проверки ваших данных с вами свяжется менеджер для подтверждения
					регистрации.
				</p>
				<p class="message">Ваш личный консультант свяжется с вами через:</p>
				<div class="counter-wrapper">
					<div class="numbers-wrapper">
						<div class="numbers-block-outer">
							<div class="numbers-block-inner">
								<span class="current-number hours">23</span>
							</div>
						</div>
						<span class="time-measure hours-span">часа</span>
					</div>
					<div class="numbers-wrapper">
						<div class="numbers-block-outer">
							<div class="numbers-block-inner">
								<span class="current-number minutes">51</span>
							</div>
						</div>
						<span class="time-measure minutes-span">минут</span>
					</div>
					<div class="numbers-wrapper">
						<div class="numbers-block-outer">
							<div class="numbers-block-inner">
								<span class="current-number seconds">23</span>
							</div>
						</div>
						<span class="time-measure seconds-span">секунд</span>
					</div>
				</div>
			</div>
		</div>

		<script src="js-files/jquery-3.7.1.min.js"></script>

		<script>
			/* COUNTER */

			var localStorage = window.localStorage,
				startDate

			if (localStorage.getItem('startDate')) {
				startDate = localStorage.getItem('startDate')
			} else {
				startDate = new Date()
				localStorage.setItem('startDate', startDate)
			}
			setTimer(startDate)

			function setTimer(startDate) {
				var deadline = new Date(
					Date.parse(startDate) + 01 * 24 * 60 * 60 * 1000
				)
				initializeClock('countdown', deadline)
			}

			// Countdown
			function getTimeRemaining(endtime) {
				var t = Date.parse(endtime) - Date.parse(new Date())
				var seconds = Math.floor((t / 1000) % 60)
				var minutes = Math.floor((t / 1000 / 60) % 60)
				var hours = Math.floor((t / (1000 * 60 * 60)) % 24)
				return {
					total: t,
					hours: hours,
					minutes: minutes,
					seconds: seconds,
				}
			}

			function initializeClock(id, endtime) {
				var clock = document.querySelector('.counter-wrapper')
				var hoursSpan = clock.querySelector('.hours')
				var minutesSpan = clock.querySelector('.minutes')
				var secondsSpan = clock.querySelector('.seconds')

				function updateClock() {
					var t = getTimeRemaining(endtime)

					hoursSpan.innerHTML = ('0' + t.hours).slice(-2)
					minutesSpan.innerHTML = ('0' + t.minutes).slice(-2)
					secondsSpan.innerHTML = ('0' + t.seconds).slice(-2)

					if (t.total <= 0) {
						startDate = new Date()
						localStorage.setItem('startDate', startDate)
						var deadline = new Date(Date.parse(startDate) + 24 * 60 * 60 * 1000)
						initializeClock('countdown', deadline)
						clearInterval(timeinterval)
					}
				}

				updateClock()
				var timeinterval = setInterval(updateClock, 1000)
			}
		</script>
	</body>
</html>
