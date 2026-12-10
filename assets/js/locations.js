// Comprehensive Global Location Data & Cascading Country / State / City Selectors
(function(global) {
  'use strict';
const LOCATION_DATA = {
  "India": {
    "code": "IN",
    "flag": "🇮🇳",
    "dial": "+91",
    "states": {
      "Tamil Nadu": [
        "Madurai", "Chennai", "Coimbatore", "Tiruchirappalli", "Salem", 
        "Tiruppur", "Erode", "Vellore", "Thoothukudi (Tuticorin)", "Hosur", 
        "Dindigul", "Thanjavur", "Ranipet", "Karur", "Nagercoil", "Kanchipuram", 
        "Sivakasi", "Cuddalore", "Kumbakonam", "Tirunelveli", "Pollachi"
      ],
      "Maharashtra": [
        "Mumbai", "Pune", "Thane", "Nagpur", "Nashik", "Aurangabad (Chhatrapati Sambhajinagar)", 
        "Kolhapur", "Solapur", "Navi Mumbai", "Pimpri-Chinchwad", "Ahmednagar", "Waluj", "Tarapur"
      ],
      "Gujarat": [
        "Ahmedabad", "Surat", "Vadodara", "Rajkot", "Bhavnagar", "Jamnagar", 
        "Gandhinagar", "Vapi", "Ankleshwar", "Morbi", "Bharuch", "Sanand", "Halol"
      ],
      "Karnataka": [
        "Bengaluru", "Peenya", "Mysuru", "Hubballi-Dharwad", "Mangaluru", 
        "Belagavi", "Davanagere", "Ballari", "Tumakuru", "Shivamogga", "Bommasandra"
      ],
      "Delhi NCR": [
        "New Delhi", "Delhi", "Okhla", "Mayapuri", "Naraina", "Patparganj", "Kirti Nagar", "Bawana"
      ],
      "Haryana": [
        "Gurugram", "Faridabad", "Manesar", "Panipat", "Sonipat", "Ambala", "Rohtak", "Bahadurgarh"
      ],
      "Uttar Pradesh": [
        "Noida", "Greater Noida", "Kanpur", "Lucknow", "Ghaziabad", "Agra", "Varanasi", "Meerut", "Aligarh"
      ],
      "Telangana": [
        "Hyderabad", "Secunderabad", "Warangal", "Nizamabad", "Karimnagar", "Medchal", "Patancheru"
      ],
      "Andhra Pradesh": [
        "Visakhapatnam", "Vijayawada", "Guntur", "Nellore", "Tirupati", "Kakinada", "Rajahmundry", "Sri City"
      ],
      "West Bengal": [
        "Kolkata", "Howrah", "Durgapur", "Asansol", "Siliguri", "Haldia"
      ],
      "Rajasthan": [
        "Jaipur", "Jodhpur", "Kota", "Bhiwadi", "Udaipur", "Ajmer", "Alwar", "Bhilwara"
      ],
      "Punjab": [
        "Ludhiana", "Amritsar", "Jalandhar", "Patiala", "Bathinda", "Mohali", "Mandi Gobindgarh"
      ],
      "Kerala": [
        "Kochi", "Thiruvananthapuram", "Kozhikode", "Thrissur", "Kollam", "Palakkad"
      ],
      "Madhya Pradesh": [
        "Indore", "Bhopal", "Pithampur", "Gwalior", "Jabalpur", "Ujjain"
      ],
      "Odisha": [
        "Bhubaneswar", "Cuttack", "Rourkela", "Sambalpur", "Jharsuguda"
      ],
      "Chhattisgarh": [
        "Raipur", "Bhilai", "Durg", "Bilaspur", "Korba"
      ],
      "Jharkhand": [
        "Jamshedpur", "Ranchi", "Dhanbad", "Bokaro Steel City"
      ],
      "Uttarakhand": [
        "Dehradun", "Haridwar", "Rudrapur", "Pantnagar", "Roorkee"
      ],
      "Himachal Pradesh": [
        "Baddi", "Shimla", "Solan", "Kala Amb", "Paonta Sahib"
      ],
      "Goa": [
        "Panaji", "Margao", "Vasco da Gama", "Verna"
      ],
      "Bihar": [
        "Patna", "Muzaffarpur", "Gaya", "Bhagalpur"
      ],
      "Assam": [
        "Guwahati", "Dibrugarh", "Silchar", "Tinsukia"
      ],
      "Puducherry": [
        "Puducherry", "Karaikal"
      ],
      "Chandigarh": [
        "Chandigarh Industrial Area"
      ]
    }
  },
  "Japan": {
    "code": "JP",
    "flag": "🇯🇵",
    "dial": "+81",
    "states": {
      "Aichi Prefecture": ["Nagoya", "Toyota", "Okazaki", "Ichinomiya", "Toyohashi"],
      "Tokyo Metropolis": ["Tokyo", "Ota Ward", "Shinagawa", "Koto Ward", "Hachioji"],
      "Osaka Prefecture": ["Osaka", "Sakai", "Higashiosaka", "Kadoma", "Suita"],
      "Kanagawa Prefecture": ["Yokohama", "Kawasaki", "Sagamihara", "Fujisawa"],
      "Kyoto Prefecture": ["Kyoto", "Uji", "Kameoka"],
      "Ishikawa Prefecture": ["Kanazawa", "Komatsu", "Hakusan"],
      "Shizuoka Prefecture": ["Hamamatsu", "Shizuoka", "Fuji"],
      "Saitama Prefecture": ["Saitama", "Kawaguchi", "Kawagoe"],
      "Hyogo Prefecture": ["Kobe", "Himeji", "Amagasaki"],
      "Fukuoka Prefecture": ["Fukuoka", "Kitakyushu"],
      "Hiroshima Prefecture": ["Hiroshima", "Fukuyama"]
    }
  },
  "Germany": {
    "code": "DE",
    "flag": "🇩🇪",
    "dial": "+49",
    "states": {
      "Bavaria": ["Munich", "Nuremberg", "Augsburg", "Regensburg", "Ingolstadt"],
      "Baden-Württemberg": ["Stuttgart", "Mannheim", "Karlsruhe", "Freiburg", "Ulm"],
      "North Rhine-Westphalia": ["Düsseldorf", "Cologne", "Dortmund", "Essen", "Duisburg"],
      "Hesse": ["Frankfurt am Main", "Wiesbaden", "Kassel", "Darmstadt"],
      "Saxony": ["Dresden", "Leipzig", "Chemnitz"],
      "Lower Saxony": ["Hanover", "Braunschweig", "Wolfsburg"],
      "Berlin": ["Berlin"],
      "Hamburg": ["Hamburg"]
    }
  },
  "United States": {
    "code": "US",
    "flag": "🇺🇸",
    "dial": "+1",
    "states": {
      "Illinois": ["Chicago", "Rockford", "Elgin", "Peoria"],
      "Michigan": ["Detroit", "Grand Rapids", "Warren", "Sterling Heights"],
      "Ohio": ["Cleveland", "Cincinnati", "Columbus", "Dayton"],
      "California": ["Los Angeles", "San Jose", "San Diego", "San Francisco"],
      "Texas": ["Houston", "Dallas", "Austin", "Fort Worth"],
      "Pennsylvania": ["Pittsburgh", "Philadelphia", "Allentown"],
      "Indiana": ["Indianapolis", "Fort Wayne", "Elkhart"],
      "Wisconsin": ["Milwaukee", "Madison", "Green Bay"],
      "New York": ["New York", "Buffalo", "Rochester"],
      "North Carolina": ["Charlotte", "Raleigh", "Greensboro"],
      "Georgia": ["Atlanta", "Savannah"]
    }
  },
  "China": {
    "code": "CN",
    "flag": "🇨🇳",
    "dial": "+86",
    "states": {
      "Shanghai": ["Shanghai", "Pudong", "Minhang", "Jiading"],
      "Guangdong": ["Shenzhen", "Guangzhou", "Dongguan", "Foshan", "Zhongshan"],
      "Zhejiang": ["Ningbo", "Hangzhou", "Wenzhou", "Jiaxing", "Taizhou"],
      "Jiangsu": ["Suzhou", "Wuxi", "Nanjing", "Changzhou"],
      "Hebei": ["Shijiazhuang", "Tangshan", "Baoding"],
      "Shandong": ["Qingdao", "Jinan", "Yantai"]
    }
  },
  "South Korea": {
    "code": "KR",
    "flag": "🇰🇷",
    "dial": "+82",
    "states": {
      "Gyeonggi-do": ["Suwon", "Seongnam", "Goyang", "Ansan", "Hwaseong", "Pyeongtaek"],
      "Seoul": ["Seoul", "Gangnam", "Guro", "Geumcheon"],
      "Busan": ["Busan", "Sasang", "Gangseo"],
      "Incheon": ["Incheon", "Namdong Industrial Complex"],
      "Gyeongsangnam-do": ["Changwon", "Gimhae"],
      "Daegu": ["Daegu"],
      "Ulsan": ["Ulsan"]
    }
  },
  "Taiwan": {
    "code": "TW",
    "flag": "🇹🇼",
    "dial": "+886",
    "states": {
      "Taichung": ["Taichung", "Daya", "Taiping", "Wuri"],
      "Taipei": ["Taipei", "Neihu"],
      "New Taipei": ["New Taipei", "Wugu", "Xinzhuang"],
      "Kaohsiung": ["Kaohsiung", "Renwu", "Daliao"],
      "Tainan": ["Tainan", "Yongkang"],
      "Taoyuan": ["Taoyuan", "Zhongli", "Guishan"],
      "Hsinchu": ["Hsinchu Science Park", "Zhubei"]
    }
  },
  "Italy": {
    "code": "IT",
    "flag": "🇮🇹",
    "dial": "+39",
    "states": {
      "Lombardy": ["Milan", "Brescia", "Bergamo", "Monza"],
      "Emilia-Romagna": ["Bologna", "Modena", "Parma", "Reggio Emilia"],
      "Piedmont": ["Turin", "Novara", "Alessandria"],
      "Veneto": ["Venice", "Verona", "Vicenza", "Padua"]
    }
  },
  "United Kingdom": {
    "code": "GB",
    "flag": "🇬🇧",
    "dial": "+44",
    "states": {
      "West Midlands": ["Birmingham", "Coventry", "Wolverhampton"],
      "Greater Manchester": ["Manchester", "Salford", "Bolton"],
      "Yorkshire": ["Sheffield", "Leeds", "Bradford"],
      "Greater London": ["London", "Croydon", "Park Royal"],
      "Scotland": ["Glasgow", "Edinburgh", "Aberdeen"]
    }
  },
  "Switzerland": {
    "code": "CH",
    "flag": "🇨🇭",
    "dial": "+41",
    "states": {
      "Canton of Bern": ["Moutier", "Biel/Bienne", "Bern"],
      "Canton of Zurich": ["Zurich", "Winterthur"],
      "Canton of Basel": ["Basel", "Liestal"],
      "Canton of Geneva": ["Geneva", "Meyrin"],
      "Canton of Vaud": ["Lausanne"],
      "Canton of St. Gallen": ["St. Gallen"]
    }
  },
  "Singapore": {
    "code": "SG",
    "flag": "🇸🇬",
    "dial": "+65",
    "states": {
      "Western Region": ["Jurong Industrial Estate", "Tuas", "Pioneer"],
      "Central Region": ["Singapore City", "Kallang"],
      "Northern Region": ["Woodlands", "Sembawang"],
      "Eastern Region": ["Changi", "Tampines"]
    }
  },
  "United Arab Emirates": {
    "code": "AE",
    "flag": "🇦🇪",
    "dial": "+971",
    "states": {
      "Dubai": ["Dubai", "Jebel Ali Free Zone (JAFZA)", "Al Quoz", "Dubai South"],
      "Abu Dhabi": ["Abu Dhabi", "Musaffah", "KIZAD", "ICAD"],
      "Sharjah": ["Sharjah Industrial Areas", "SAIF Zone"]
    }
  },
  "Vietnam": {
    "code": "VN",
    "flag": "🇻🇳",
    "dial": "+84",
    "states": {
      "Ho Chi Minh City": ["Ho Chi Minh City", "Tan Binh", "Thu Duc"],
      "Binh Duong": ["Thu Dau Mot", "VSIP Industrial Park", "Ben Cat"],
      "Dong Nai": ["Bien Hoa", "Long Thanh"],
      "Hanoi": ["Hanoi", "Bac Tu Liem"],
      "Hai Phong": ["Hai Phong", "Dinh Vu"]
    }
  },
  "Malaysia": {
    "code": "MY",
    "flag": "🇲🇾",
    "dial": "+60",
    "states": {
      "Selangor": ["Shah Alam", "Petaling Jaya", "Klang"],
      "Penang": ["George Town", "Bayan Lepas", "Batu Kawan"],
      "Johor": ["Johor Bahru", "Pasir Gudang"],
      "Kuala Lumpur": ["Kuala Lumpur"]
    }
  },
  "Turkey": {
    "code": "TR",
    "flag": "🇹🇷",
    "dial": "+90",
    "states": {
      "Marmara": ["Istanbul", "Bursa", "Kocaeli (Gebze)"],
      "Aegean": ["Izmir", "Manisa"],
      "Central Anatolia": ["Ankara", "Konya"]
    }
  },
  "Spain": {
    "code": "ES",
    "flag": "🇪🇸",
    "dial": "+34",
    "states": {
      "Catalonia": ["Barcelona", "Sabadell", "Terrassa"],
      "Madrid": ["Madrid", "Getafe", "Leganes"],
      "Basque Country": ["Bilbao", "Vitoria-Gasteiz"],
      "Valencia": ["Valencia", "Alicante"]
    }
  },
  "France": {
    "code": "FR",
    "flag": "🇫🇷",
    "dial": "+33",
    "states": {
      "Île-de-France": ["Paris", "Boulogne-Billancourt"],
      "Auvergne-Rhône-Alpes": ["Lyon", "Grenoble"],
      "Occitanie": ["Toulouse", "Montpellier"]
    }
  },
  "Canada": {
    "code": "CA",
    "flag": "🇨🇦",
    "dial": "+1",
    "states": {
      "Ontario": ["Toronto", "Mississauga", "Brampton", "Hamilton", "Windsor"],
      "Quebec": ["Montreal", "Quebec City"],
      "British Columbia": ["Vancouver", "Surrey"],
      "Alberta": ["Calgary", "Edmonton"]
    }
  },
  "Australia": {
    "code": "AU",
    "flag": "🇦🇺",
    "dial": "+61",
    "states": {
      "Victoria": ["Melbourne", "Dandenong", "Geelong"],
      "New South Wales": ["Sydney", "Parramatta", "Newcastle"],
      "Queensland": ["Brisbane"],
      "Western Australia": ["Perth"]
    }
  },
  "Saudi Arabia": {
    "code": "SA",
    "flag": "🇸🇦",
    "dial": "+966",
    "states": {
      "Eastern Province": ["Dammam", "Jubail Industrial City", "Al Khobar"],
      "Riyadh Region": ["Riyadh", "Second Industrial City"],
      "Makkah Region": ["Jeddah", "Yanbu Industrial City"]
    }
  },
  "Brazil": {
    "code": "BR",
    "flag": "🇧🇷",
    "dial": "+55",
    "states": {
      "São Paulo": ["São Paulo", "Campinas", "São Bernardo do Campo"],
      "Rio de Janeiro": ["Rio de Janeiro", "Duque de Caxias"],
      "Minas Gerais": ["Belo Horizonte", "Betim"]
    }
  },
  "Mexico": {
    "code": "MX",
    "flag": "🇲🇽",
    "dial": "+52",
    "states": {
      "Nuevo León": ["Monterrey", "Apodaca"],
      "Mexico City": ["Mexico City"],
      "Jalisco": ["Guadalajara", "Zapopan"],
      "Querétaro": ["Querétaro"]
    }
  },
  "Indonesia": {
    "code": "ID",
    "flag": "🇮🇩",
    "dial": "+62",
    "states": {
      "West Java": ["Bekasi", "Cikarang", "Karawang", "Bandung"],
      "DKI Jakarta": ["Jakarta", "Pulo Gadung"],
      "East Java": ["Surabaya", "Sidoarjo"]
    }
  },
  "Poland": {
    "code": "PL",
    "flag": "🇵🇱",
    "dial": "+48",
    "states": {
      "Silesia": ["Katowice", "Gliwice", "Sosnowiec"],
      "Masovia": ["Warsaw", "Radom"],
      "Lower Silesia": ["Wroclaw"]
    }
  },
  "Sweden": {
    "code": "SE",
    "flag": "🇸🇪",
    "dial": "+46",
    "states": {
      "Stockholm": ["Stockholm", "Södertälje"],
      "Västra Götaland": ["Gothenburg", "Borås"],
      "Skåne": ["Malmö", "Helsingborg"]
    }
  },
  "Netherlands": {
    "code": "NL",
    "flag": "🇳🇱",
    "dial": "+31",
    "states": {
      "North Holland": ["Amsterdam", "Haarlem"],
      "South Holland": ["Rotterdam", "The Hague"],
      "North Brabant": ["Eindhoven", "Tilburg"]
    }
  },
  "Other Worldwide": {
    "code": "INT",
    "flag": "🌐",
    "dial": "+",
    "states": {
      "International / Other Region": ["Industrial Hub / Capital", "Other City"]
    }
  }
};

const ALL_WORLD_COUNTRIES = [
  "India", "Japan", "Germany", "United States", "China", "South Korea", "Taiwan", "Italy", "United Kingdom", "Switzerland", "Singapore", "United Arab Emirates", "Vietnam", "Malaysia", "Turkey", "Spain", "France", "Canada", "Australia", "Saudi Arabia", "Brazil", "Mexico", "Indonesia", "Poland", "Sweden", "Netherlands",
  "Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Austria", "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cambodia", "Cameroon", "Cape Verde", "Central African Republic", "Chad", "Chile", "Colombia", "Comoros", "Congo", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czech Republic", "Denmark", "Djibouti", "Dominica", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia", "Fiji", "Finland", "Gabon", "Gambia", "Georgia", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea", "Guyana", "Haiti", "Honduras", "Hungary", "Iceland", "Iran", "Iraq", "Ireland", "Israel", "Ivory Coast", "Jamaica", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Kuwait", "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg", "Madagascar", "Malawi", "Maldives", "Mali", "Malta", "Mauritania", "Mauritius", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauru", "Nepal", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Macedonia", "Norway", "Oman", "Pakistan", "Palau", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Portugal", "Qatar", "Romania", "Russia", "Rwanda", "Saint Kitts and Nevis", "Saint Lucia", "Samoa", "San Marino", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Sudan", "Sri Lanka", "Sudan", "Suriname", "Syria", "Tajikistan", "Tanzania", "Thailand", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkmenistan", "Tuvalu", "Uganda", "Ukraine", "Uruguay", "Uzbekistan", "Vanuatu", "Vatican City", "Venezuela", "Yemen", "Zambia", "Zimbabwe", "Other Worldwide"
];

// Initialize all countries into LOCATION_DATA
ALL_WORLD_COUNTRIES.forEach(c => {
  if (!LOCATION_DATA[c]) {
    LOCATION_DATA[c] = {
      code: c.slice(0, 2).toUpperCase(),
      flag: "🌐",
      dial: "+",
      states: {
        "Main Industrial Region": ["Capital City", "Industrial Corridor", "Port District"],
        "Other State / Province": ["General Industrial Area"]
      }
    };
  }
});

  global.JMH_LOCATION_DATA = LOCATION_DATA;
  global.JMH_ALL_WORLD_COUNTRIES = ALL_WORLD_COUNTRIES;

  global.JmhLocationCascade = {
    init: function(config) {
      const countryEl = document.getElementById(config.countryId);
      const stateEl = document.getElementById(config.stateId);
      const cityEl = document.getElementById(config.cityId);
      if (!countryEl || !stateEl || !cityEl) return null;

      function populateCountries() {
        countryEl.innerHTML = '';
        if (config.countryPlaceholder) {
          const ph = document.createElement('option');
          ph.value = '';
          ph.textContent = config.countryPlaceholder;
          countryEl.appendChild(ph);
        }
        ALL_WORLD_COUNTRIES.forEach(function(country) {
          if (LOCATION_DATA[country]) {
            const opt = document.createElement('option');
            opt.value = country;
            opt.textContent = LOCATION_DATA[country].flag + ' ' + country;
            countryEl.appendChild(opt);
          }
        });
      }

      function updateCities(selectedCity) {
        const country = countryEl.value;
        const state = stateEl.value;
        cityEl.innerHTML = '';

        if (!country || !state) {
          const ph = document.createElement('option');
          ph.value = '';
          ph.textContent = config.cityPlaceholder || 'Select City *';
          cityEl.appendChild(ph);
          return;
        }
        if (config.cityPlaceholder) {
          const ph = document.createElement('option');
          ph.value = '';
          ph.textContent = config.cityPlaceholder;
          cityEl.appendChild(ph);
        }

        const cities = (LOCATION_DATA[country] && LOCATION_DATA[country].states && LOCATION_DATA[country].states[state])
          ? LOCATION_DATA[country].states[state]
          : ['Capital City', 'Industrial Hub'];

        cities.forEach(function(city) {
          const opt = document.createElement('option');
          opt.value = city;
          opt.textContent = city;
          cityEl.appendChild(opt);
        });

        if (selectedCity && cities.indexOf(selectedCity) !== -1) {
          cityEl.value = selectedCity;
        }
      }

      function updateStates(selectedState, selectedCity) {
        const country = countryEl.value;
        stateEl.innerHTML = '';

        if (!country) {
          const ph = document.createElement('option');
          ph.value = '';
          ph.textContent = config.statePlaceholder || 'Select State / Province *';
          stateEl.appendChild(ph);
          updateCities(null);
          return;
        }
        if (config.statePlaceholder) {
          const ph = document.createElement('option');
          ph.value = '';
          ph.textContent = config.statePlaceholder;
          stateEl.appendChild(ph);
        }

        const states = (LOCATION_DATA[country] && LOCATION_DATA[country].states)
          ? LOCATION_DATA[country].states
          : { 'Main Industrial Region': ['Capital City', 'Industrial Corridor'] };

        Object.keys(states).forEach(function(st) {
          const opt = document.createElement('option');
          opt.value = st;
          opt.textContent = st;
          stateEl.appendChild(opt);
        });

        if (selectedState && states[selectedState]) {
          stateEl.value = selectedState;
        }

        updateCities(selectedCity || null);
      }

      countryEl.addEventListener('change', function() {
        updateStates(null, null);
      });

      stateEl.addEventListener('change', function() {
        updateCities(null);
      });

      populateCountries();
      updateStates(config.defaultState || null, config.defaultCity || null);

      return {
        populateCountries: populateCountries,
        updateStates: updateStates,
        updateCities: updateCities
      };
    }
  };
})(window);