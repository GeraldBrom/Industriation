// Country flags helper - adds SVG flags next to country names
const flagCache = {};

async function loadFlag(countryCode) {
    if (flagCache[countryCode]) {
        return flagCache[countryCode];
    }

    try {
        const flagUrl = `https://purecatamphetamine.github.io/country-flag-icons/3x2/${countryCode}.svg`;
        const response = await fetch(flagUrl);

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const flagSvg = await response.text();
        flagCache[countryCode] = flagSvg;
        return flagSvg;
    } catch (error) {
        return null;
    }
}

const countryNameMapping = {
    'россия': 'RU',
    'германия': 'DE',
    'франция': 'FR',
    'италия': 'IT',
    'испания': 'ES',
    'великобритания': 'GB',
    'англия': 'GB',
    'нидерланды': 'NL',
    'голландия': 'NL',
    'бельгия': 'BE',
    'австрия': 'AT',
    'швейцария': 'CH',
    'польша': 'PL',
    'чехия': 'CZ',
    'словакия': 'SK',
    'венгрия': 'HU',
    'румыния': 'RO',
    'болгария': 'BG',
    'хорватия': 'HR',
    'сербия': 'RS',
    'словения': 'SI',
    'греция': 'GR',
    'португалия': 'PT',
    'швеция': 'SE',
    'норвегия': 'NO',
    'дания': 'DK',
    'финляндия': 'FI',
    'исландия': 'IS',
    'ирландия': 'IE',
    'литва': 'LT',
    'латвия': 'LV',
    'эстония': 'EE',
    'украина': 'UA',
    'беларусь': 'BY',
    'молдова': 'MD',
    'китай': 'CN',
    'япония': 'JP',
    'корея': 'KR',
    'южная корея': 'KR',
    'северная корея': 'KP',
    'индия': 'IN',
    'тайланд': 'TH',
    'вьетнам': 'VN',
    'малайзия': 'MY',
    'сингапур': 'SG',
    'индонезия': 'ID',
    'филиппины': 'PH',
    'турция': 'TR',
    'израиль': 'IL',
    'саудовская аравия': 'SA',
    'иран': 'IR',
    'ирак': 'IQ',
    'казахстан': 'KZ',
    'узбекистан': 'UZ',
    'туркменистан': 'TM',
    'киргизия': 'KG',
    'таджикистан': 'TJ',
    'афганистан': 'AF',
    'пакистан': 'PK',
    'бангладеш': 'BD',
    'шри-ланка': 'LK',
    'мьянма': 'MM',
    'камбоджа': 'KH',
    'лаос': 'LA',
    'монголия': 'MN',
    'тайвань': 'TW',
    'сша': 'US',
    'соединенные штаты': 'US',
    'канада': 'CA',
    'мексика': 'MX',
    'бразилия': 'BR',
    'аргентина': 'AR',
    'чили': 'CL',
    'перу': 'PE',
    'колумбия': 'CO',
    'венесуэла': 'VE',
    'эквадор': 'EC',
    'боливия': 'BO',
    'парагвай': 'PY',
    'уругвай': 'UY',
    'египет': 'EG',
    'марокко': 'MA',
    'алжир': 'DZ',
    'тунис': 'TN',
    'ливия': 'LY',
    'судан': 'SD',
    'эфиопия': 'ET',
    'кения': 'KE',
    'танзания': 'TZ',
    'уганда': 'UG',
    'руанда': 'RW',
    'южная африка': 'ZA',
    'нигерия': 'NG',
    'гана': 'GH',
    'кот-д\'ивуар': 'CI',
    'сенегал': 'SN',
    'мали': 'ML',
    'буркина-фасо': 'BF',
    'нигер': 'NE',
    'чад': 'TD',
    'камерун': 'CM',
    'габон': 'GA',
    'конго': 'CG',
    'зимбабве': 'ZW',
    'ботсвана': 'BW',
    'намибия': 'NA',
    'замбия': 'ZM',
    'малави': 'MW',
    'мозамбик': 'MZ',
    'мадагаскар': 'MG',
    'маврикий': 'MU',
    'австралия': 'AU',
    'новая зеландия': 'NZ',
    'фиджи': 'FJ',
    'папуа-новая гвинея': 'PG',
    'вануату': 'VU',
    'тонга': 'TO',
    'самоа': 'WS',
    'соломоновы острова': 'SB',
    'микронезия': 'FM',
    'палау': 'PW',
    'маршалловы острова': 'MH',
    'науру': 'NR',
    'тувалу': 'TV',
    'кирибати': 'KI',
    'germany': 'DE',
    'france': 'FR',
    'italy': 'IT',
    'spain': 'ES',
    'united kingdom': 'GB',
    'netherlands': 'NL',
    'belgium': 'BE',
    'austria': 'AT',
    'switzerland': 'CH',
    'poland': 'PL',
    'czech republic': 'CZ',
    'slovakia': 'SK',
    'hungary': 'HU',
    'romania': 'RO',
    'bulgaria': 'BG',
    'croatia': 'HR',
    'serbia': 'RS',
    'slovenia': 'SI',
    'greece': 'GR',
    'portugal': 'PT',
    'sweden': 'SE',
    'norway': 'NO',
    'denmark': 'DK',
    'finland': 'FI',
    'iceland': 'IS',
    'ireland': 'IE',
    'lithuania': 'LT',
    'latvia': 'LV',
    'estonia': 'EE',
    'ukraine': 'UA',
    'belarus': 'BY',
    'moldova': 'MD',
    'china': 'CN',
    'japan': 'JP',
    'south korea': 'KR',
    'north korea': 'KP',
    'india': 'IN',
    'thailand': 'TH',
    'vietnam': 'VN',
    'malaysia': 'MY',
    'singapore': 'SG',
    'indonesia': 'ID',
    'philippines': 'PH',
    'turkey': 'TR',
    'israel': 'IL',
    'saudi arabia': 'SA',
    'iran': 'IR',
    'iraq': 'IQ',
    'kazakhstan': 'KZ',
    'uzbekistan': 'UZ',
    'turkmenistan': 'TM',
    'kyrgyzstan': 'KG',
    'tajikistan': 'TJ',
    'afghanistan': 'AF',
    'pakistan': 'PK',
    'bangladesh': 'BD',
    'sri lanka': 'LK',
    'myanmar': 'MM',
    'cambodia': 'KH',
    'laos': 'LA',
    'mongolia': 'MN',
    'taiwan': 'TW',
    'united states': 'US',
    'canada': 'CA',
    'mexico': 'MX',
    'brazil': 'BR',
    'argentina': 'AR',
    'chile': 'CL',
    'peru': 'PE',
    'colombia': 'CO',
    'venezuela': 'VE',
    'ecuador': 'EC',
    'bolivia': 'BO',
    'paraguay': 'PY',
    'uruguay': 'UY',
    'egypt': 'EG',
    'morocco': 'MA',
    'algeria': 'DZ',
    'tunisia': 'TN',
    'libya': 'LY',
    'sudan': 'SD',
    'ethiopia': 'ET',
    'kenya': 'KE',
    'tanzania': 'TZ',
    'uganda': 'UG',
    'rwanda': 'RW',
    'south africa': 'ZA',
    'nigeria': 'NG',
    'ghana': 'GH',
    'ivory coast': 'CI',
    'senegal': 'SN',
    'mali': 'ML',
    'burkina faso': 'BF',
    'niger': 'NE',
    'chad': 'TD',
    'cameroon': 'CM',
    'gabon': 'GA',
    'congo': 'CG',
    'zimbabwe': 'ZW',
    'botswana': 'BW',
    'namibia': 'NA',
    'zambia': 'ZM',
    'malawi': 'MW',
    'mozambique': 'MZ',
    'madagascar': 'MG',
    'mauritius': 'MU',
    'australia': 'AU',
    'new zealand': 'NZ',
    'fiji': 'FJ',
    'papua new guinea': 'PG',
    'vanuatu': 'VU',
    'tonga': 'TO',
    'samoa': 'WS',
    'solomon islands': 'SB',
    'micronesia': 'FM',
    'palau': 'PW',
    'marshall islands': 'MH',
    'nauru': 'NR',
    'tuvalu': 'TV',
    'kiribati': 'KI',
    'russia': 'RU'
};

export async function getCountryFlag(countryName) {
    if (!countryName || typeof countryName !== 'string') {
        return null;
    }

    const normalizedName = countryName.toLowerCase().trim();

    try {
        // Сначала пробуем найти в маппинге
        const countryCode = countryNameMapping[normalizedName];
        if (countryCode) {
            return await loadFlag(countryCode);
        }

        // Если это уже код страны (2 буквы), пробуем загрузить флаг напрямую
        if (countryName.length === 2) {
            return await loadFlag(countryName.toUpperCase());
        }

        return null;
    } catch (error) {
        return null;
    }
}

// Инициализация флагов для атрибутов стран
export function initCountryFlags() {
    document.addEventListener('DOMContentLoaded', async function () {
        // Находим все элементы с атрибутами стран
        const countryElements = document.querySelectorAll('.country-attribute[data-country-name]');

        // Обрабатываем элементы асинхронно
        for (const element of countryElements) {
            const countryName = element.getAttribute('data-country-name').trim();

            if (countryName) {
                try {
                    const flag = await getCountryFlag(countryName);

                    if (flag) {
                        const newHTML = `<span class="country-with-flag">${countryName} <span class="country-flag">${flag}</span></span>`;
                        element.innerHTML = newHTML;
                    }
                } catch (error) {
                    // Тихо игнорируем ошибки
                }
            }
        }
    });
}
