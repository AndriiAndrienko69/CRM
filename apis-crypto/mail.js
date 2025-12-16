/*
 * Auto-generate diverse-looking email from first & last name WITHOUT editing index.html.
 * Key changes:
 *  - Large pool of patterns (order, separators, initials, compact forms, numeric suffixes)
 *  - Deterministic per-name variation via hash (so different users look different, but stable per user)
 *  - Preserves original behaviors: country-based domain, stop on manual edit, safe duplicate IDs
 *  - [SUFFIX] Optional unique suffix to reduce duplicates for identical full names (rand / from field)
 */
(function () {
	'use strict'

	// === [SUFFIX] CONFIG ====================================================
	// 'none' | 'rand2' | 'rand4' | 'field:phone:3' (останнє = взяти 3 останні цифри з input[name="phone"])
	const UNIQUE_STRATEGY = 'rand2'   // ← змінюй тут під свої задачі
	// Додати роздільник перед суфіксом? 'auto' | '.' | '-' | '_' | '' ('' = без роздільника)
	const SUFFIX_SEPARATOR = ''   // 'auto' підбирає з ['.','-','_',''] детерміновано від імені

	// --- Helpers ------------------------------------------------------------
	const CYR_MAP = {
		А:'A', а:'a', Б:'B', б:'b', В:'V', в:'v', Г:'G', г:'g', Д:'D', д:'d',
		Е:'E', е:'e', Ё:'E', ё:'e', Ж:'Zh', ж:'zh', З:'Z', з:'z', И:'I', и:'i',
		Й:'Y', й:'y', К:'K', к:'k', Л:'L', л:'l', М:'M', м:'m', Н:'N', н:'n',
		О:'O', о:'o', П:'P', п:'p', Р:'R', р:'r', С:'S', с:'s', Т:'T', т:'t',
		У:'U', у:'u', Ф:'F', ф:'f', Х:'Kh', х:'kh', Ц:'Ts', ц:'ts', Ч:'Ch', ч:'ch',
		Ш:'Sh', ш:'sh', Щ:'Shch', щ:'shch', Ы:'Y', ы:'y', Э:'E', э:'e', Ю:'Yu', ю:'yu', Я:'Ya', я:'ya', Ь:'', ь:'', Ъ:'', ъ:'',
		І:'I', і:'i', Ї:'Yi', ї:'yi', Є:'Ye', є:'ye', Ґ:'G', ґ:'g',
		Ә:'A', ә:'a', Ғ:'G', ғ:'g', Қ:'K', қ:'k', Ң:'N', ң:'n', Ө:'O', ө:'o', Ұ:'U', ұ:'u', Ү:'U', ү:'u', Һ:'H', һ:'h', І:'I', і:'i'
	}

	function translit(str) {
		return (str || '').split('').map(ch => (CYR_MAP[ch] !== undefined ? CYR_MAP[ch] : ch)).join('')
	}

	function cleanPart(str) {
		return translit(str)
			.toLowerCase()
			.replace(/[^a-z0-9]+/g, '.') // non-alphanumeric -> dot
			.replace(/\.+/g, '.')        // collapse dots
			.replace(/^\.|\.$/g, '')     // trim leading/trailing dot
	}

	function chooseDomain() {
		const country = (document.querySelector('input[name="country_code"]')?.value || '').toLowerCase()
		if (country === 'kz') return 'gmail.com'
		if (country === 'ru') return 'mail.ru'
		return 'gmail.com'
	}

	// Simple stable hash (djb2)
	function hashString(s) {
		let h = 5381
		for (let i = 0; i < s.length; i++) {
			h = ((h << 5) + h) + s.charCodeAt(i)
			h |= 0
		}
		return Math.abs(h)
	}

	// Left-pad numbers
	function pad(n, size) {
		let s = String(n)
		while (s.length < size) s = '0' + s
		return s
	}

	// === [SUFFIX] helpers ===================================================
	function getSuffixKey(strategy, f, l) {
		return `emailSuffix:${strategy}:${f}|${l}`
	}

	function pickAutoSeparator(f, l) {
		if (SUFFIX_SEPARATOR !== 'auto') return SUFFIX_SEPARATOR
		const seps = ['.', '-', '_', '']
		return seps[ hashString(`${f}|${l}`) % seps.length ]
	}

	function getUniqueSuffix(f, l) {
		if (UNIQUE_STRATEGY === 'none') return ''
		const key = getSuffixKey(UNIQUE_STRATEGY, f, l)

		// стабілізуємо в межах сесії
		try {
			const cached = sessionStorage.getItem(key)
			if (cached !== null) return cached
		} catch {}

		let suffix = ''
		if (UNIQUE_STRATEGY === 'rand2' || UNIQUE_STRATEGY === 'rand4') {
			const len = UNIQUE_STRATEGY === 'rand2' ? 1 : 4
			try {
				const buf = new Uint32Array(1)
				(self.crypto || window.crypto).getRandomValues(buf)
				const mod = Math.pow(10, len)
				suffix = String(buf[0] % mod).padStart(len, '0')
			} catch {
				// fallback менш криптографічний
				const mod = Math.pow(10, len)
				suffix = String((Date.now() ^ Math.random()*1e9) % mod | 0).padStart(len, '0')
			}
		} else if (UNIQUE_STRATEGY.startsWith('field:')) {
			// приклад: 'field:phone:3' -> взяти останні 3 цифри з input[name="phone"]
			const [, field, countStr] = UNIQUE_STRATEGY.split(':')
			const n = parseInt(countStr || '2', 10)
			const val = document.querySelector(`input[name="${field}"]`)?.value || ''
			const digits = (val.match(/\d+/g) || []).join('')
			suffix = digits.slice(-n)
		}

		// збережемо для стабільності протягом сесії (але не назавжди)
		try { sessionStorage.setItem(key, suffix) } catch {}
		return suffix
	}
	// =======================================================================

	// Build a diversified set of patterns
	function buildCandidates(first, last) {
		const f = cleanPart(first)
		const l = cleanPart(last)
		if (!f && !l) return []

		const fi = f ? f[0] : ''
		const li = l ? l[0] : ''

		// Common separators allowed in local-part
		const sep = ['.', '-', '_', ''] // '' = compact

		// Base combos (no numbers)
		let combos = [
			() => (f && l) ? `${f}.${l}` : f,
			() => (f && l) ? `${f}-${l}` : f,
			() => (f && l) ? `${f}_${l}` : f,
			() => (f && l) ? `${l}.${f}` : f,
			() => (f && l) ? `${l}-${f}` : f,
			() => (f && l) ? `${l}_${f}` : f,
			() => (f && l) ? `${fi}.${l}` : f,
			() => (f && l) ? `${f}.${li}` : f,
			() => (f && l) ? `${fi}${l}` : f,
			() => (f && l) ? `${l}${fi}` : f,
			() => (f && l) ? `${f}${l}` : f,
			() => (f && l) ? `${l}${f}` : f,
			() => (f && l) ? `${fi}${li}` : f,
			() => (f && l) ? `${fi}.${li}` : f,
			() => (f && l) ? `${fi}-${l}` : f,
			() => (f && l) ? `${f}-${li}` : f,
			() => (f && l) ? `${fi}_${l}` : f,
			() => (f && l) ? `${f}_${li}` : f,
		]

		// Numeric-suffixed combos (stable from hash)
		const baseHash = hashString(`${f}|${l}`)
		const nu2 = pad(baseHash % 100, 2)          // 00..99
		const nu3 = pad(baseHash % 1000, 3)         // 000..999
		const nuYY = pad((baseHash % 90) + 10, 2)   // 10..99

		const withNum = [
			() => (f && l) ? `${f}.${l}${nu2}` : `${f}${nu2}`,
			() => (f && l) ? `${f}-${l}${nu2}` : `${f}-${nu2}`,
			() => (f && l) ? `${f}_${l}${nu2}` : `${f}_${nu2}`,
			() => (f && l) ? `${l}.${f}${nu2}` : `${f}${nu2}`,
			() => (f && l) ? `${fi}.${l}${nu2}` : `${f}${nu2}`,
			() => (f && l) ? `${f}.${li}${nu2}` : `${f}${nu2}`,
			() => (f && l) ? `${fi}${l}${nu2}` : `${f}${nu2}`,
			() => (f && l) ? `${f}${l}${nu2}` : `${f}${nu2}`,
			() => (f && l) ? `${f}${sep[baseHash % sep.length]}${l}${nu3}` : `${f}${nu3}`,
			() => (f && l) ? `${l}${sep[(baseHash >> 2) % sep.length]}${f}${nuYY}` : `${f}${nuYY}`,
		]

		// "Playful" (devowel)
		const devowel = s => s ? (s[0] + s.slice(1).replace(/[aeiou]/g, '')) : s
		const fd = devowel(f)
		const ld = devowel(l)

		const playful = [
			() => (f && l) ? `${fd}.${ld}` : fd,
			() => (f && l) ? `${fd}${ld}` : fd,
			() => (f && l) ? `${fd}_${ld}${nu2}` : `${fd}${nu2}`,
			() => (f && l) ? `${fi}${ld}${nu2}` : `${fd}${nu2}`,
		]

		// Collect and normalize
		const raw = [...combos, ...withNum, ...playful].map(fn => fn())
		const uniq = Array.from(new Set(
			raw
				.map(x => x.replace(/\.+/g, '.').replace(/^\.|\.$/g, '')) // safety
				.filter(Boolean)
				.map(x => x.slice(0, 64)) // local-part length limit
		))

		return uniq
	}

	// --- Core ---------------------------------------------------------------
	function init() {
		const firstInput = document.querySelector('input[name="name"]')
		const lastInput = document.querySelector('input[name="last"]')
		const emailInput = document.querySelector('input[name="email"][type="email"]')
		if (!firstInput || !emailInput) return // Nothing to do

		let domain = chooseDomain()
		let userEdited = false
		let internalUpdate = false
		let chosenIndex = null // lock-in chosen variant per (f,l) to avoid flicker while typing

		function pickVariant(candidates, f, l) {
			if (!candidates.length) return ''
			// Deterministic index from name hash so different users look different, but stable per (f,l)
			const h = hashString(`${f}|${l}`)
			return candidates[h % candidates.length]
		}

		function generateEmail() {
			if (userEdited) return
			const f = cleanPart(firstInput.value)
			const l = lastInput ? cleanPart(lastInput.value) : ''
			if (!f) return

			const cands = buildCandidates(f, l)

			const key = `${f}|${l}`
			if (generateEmail._lastKey !== key) {
				generateEmail._lastKey = key
				chosenIndex = null
			}

			let local
			if (chosenIndex == null) {
				local = pickVariant(cands, f, l)
				chosenIndex = cands.indexOf(local)
				if (chosenIndex < 0) chosenIndex = 0
			} else {
				local = cands[chosenIndex] || cands[0]
			}

			// === [SUFFIX] apply unique suffix =================================
			const suffix = getUniqueSuffix(f, l)
			if (suffix) {
				const sep = pickAutoSeparator(f, l)
				// Не допускаємо подвоєння крапок
				const safeSep = sep === '.' && local.endsWith('.') ? '' : sep
				local = (safeSep ? (local + safeSep + suffix) : (local + suffix))
			}
			// ===================================================================

			local = local.replace(/\.+/g, '.').replace(/^\.|\.$/g, '')
			const nextValue = local + '@' + domain
			if (emailInput.value !== nextValue) {
				internalUpdate = true
				emailInput.value = nextValue
				internalUpdate = false
			}
		}
		generateEmail._lastKey = ''

		// Stop auto if user manually edits email
		emailInput.addEventListener('input', () => {
			if (!internalUpdate) userEdited = true
		})
		emailInput.addEventListener('focus', () => {
			// If empty on focus, resume generation
			if (!emailInput.value) userEdited = false
		})

		firstInput.addEventListener('input', generateEmail)
		if (lastInput) lastInput.addEventListener('input', generateEmail)

		// Re-evaluate domain if country changes dynamically
		const countryInput = document.querySelector('input[name="country_code"]')
		if (countryInput) {
			countryInput.addEventListener('input', () => {
				const next = chooseDomain()
				if (next !== domain) {
					domain = next
					generateEmail()
				}
			})
		}

		// Initial attempt (for autofill)
		setTimeout(generateEmail, 60)
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init)
	} else {
		init()
	}
})()
