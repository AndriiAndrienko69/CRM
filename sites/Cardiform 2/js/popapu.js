// Генеруємо по 40 фраз для кожної підтримуваної мови на основі шаблонів

const i18nData = {
  en: {
    names: ["John", "Emma", "Liam", "Sophia", "Oliver", "Ava", "Noah", "Mia", "Lucas", "Isabella", "Ethan", "Charlotte", "James", "Amelia", "Benjamin", "Emily"],
    fromCities: [
      "from London", "from Berlin", "from Paris", "from Madrid", "from Rome", "from New York",
      "from Toronto", "from Sydney", "from Dublin", "from Amsterdam", "from Vienna", "from Zurich"
    ],
    inCities: [
      "in London", "in Berlin", "in Paris", "in Madrid", "in Rome", "in New York",
      "in Toronto", "in Sydney", "in Dublin", "in Amsterdam", "in Vienna", "in Zurich"
    ],
    templates: [
      "{name} {fromCity} just made a purchase.",
      "Someone {inCity} just placed an order.",
      "{name} completed a purchase a few minutes ago.",
      "New order received {fromCity}!",
      "{name} just placed an order.",
      "A customer {inCity} made a purchase.",
      "{name} just checked out.",
      "Order received {fromCity}.",
    ],
  },

  ua: {
    names: ["Олена", "Іван", "Марія", "Андрій", "Софія", "Олександр", "Катерина", "Михайло", "Наталія", "Богдан", "Владислав", "Анастасія"],
    fromCities: [
      "з Києва", "зі Львова", "з Харкова", "з Одеси", "з Дніпра", "з Вінниці",
      "з Полтави", "із Запоріжжя", "з Чернігова", "з Чернівців"
    ],
    inCities: [
      "у Києві", "у Львові", "у Харкові", "в Одесі", "у Дніпрі", "у Вінниці",
      "у Полтаві", "у Запоріжжі", "у Чернігові", "у Чернівцях"
    ],
    templates: [
      "{name} {fromCity} щойно оформив(-ла) замовлення.",
      "Хтось {inCity} щойно здійснив покупку.",
      "Нове замовлення {fromCity}!",
      "Отримано замовлення {fromCity}.",
      "Клієнт {inCity} щойно завершив покупку.",
      "Покупку здійснено кілька хвилин тому.",
      "{name} щойно завершив(-ла) покупку.",
      "Замовлення {inCity} підтверджено.",
    ],
  },

  es: {
    names: ["Juan", "Lucía", "Carlos", "María", "Pablo", "Ana", "Luis", "Sofía", "Diego", "Laura", "Miguel", "Elena"],
    fromCities: [
      "de Madrid", "de Barcelona", "de Valencia", "de Sevilla", "de Bilbao",
      "de Lima", "de Buenos Aires", "de Bogotá", "de Ciudad de México", "de Santiago"
    ],
    inCities: [
      "en Madrid", "en Barcelona", "en Valencia", "en Sevilla", "en Bilbao",
      "en Lima", "en Buenos Aires", "en Bogotá", "en Ciudad de México", "en Santiago"
    ],
    templates: [
      "{name} {fromCity} acaba de realizar una compra.",
      "Alguien {inCity} acaba de hacer un pedido.",
      "{name} finalizó su compra hace unos minutos.",
      "¡Nuevo pedido recibido {fromCity}!",
      "Un cliente {inCity} realizó una compra.",
      "Pedido recibido {fromCity}.",
      "{name} acaba de finalizar su pedido.",
      "Alguien {inCity} completó una compra.",
    ],
  },

  "es-mx": {
    names: ["Juan", "María", "Luis", "Ana", "Carlos", "Sofía", "Jorge", "Fernanda", "Miguel", "Valeria", "Pedro", "Andrea"],
    fromCities: [
      "de Ciudad de México", "de Guadalajara", "de Monterrey", "de Puebla", "de Tijuana",
      "de Mérida", "de León", "de Querétaro", "de Toluca", "de Cancún"
    ],
    inCities: [
      "en Ciudad de México", "en Guadalajara", "en Monterrey", "en Puebla", "en Tijuana",
      "en Mérida", "en León", "en Querétaro", "en Toluca", "en Cancún"
    ],
    templates: [
      "{name} {fromCity} acaba de realizar una compra.",
      "Alguien {inCity} acaba de hacer un pedido.",
      "{name} finalizó su compra hace unos minutos.",
      "¡Nuevo pedido recibido {fromCity}!",
      "Un cliente {inCity} hizo una compra.",
      "Pedido recibido {fromCity}.",
      "{name} acaba de finalizar su pedido.",
      "Alguien {inCity} completó una compra.",
    ],
  },

  pt: {
    names: ["João", "Maria", "Lucas", "Ana", "Pedro", "Beatriz", "Gabriel", "Sofia", "Bruno", "Carolina", "Rafael", "Larissa"],
    fromCities: [
      "de Lisboa", "do Porto", "de Curitiba", "de São Paulo", "de Brasília",
      "do Rio de Janeiro", "de Salvador", "de Belo Horizonte", "de Recife", "de Fortaleza"
    ],
    inCities: [
      "em Lisboa", "no Porto", "em Curitiba", "em São Paulo", "em Brasília",
      "no Rio de Janeiro", "em Salvador", "em Belo Horizonte", "em Recife", "em Fortaleza"
    ],
    templates: [
      "{name} {fromCity} acabou de fazer uma compra.",
      "Alguém {inCity} acabou de fazer um pedido.",
      "{name} finalizou a compra há alguns minutos.",
      "Novo pedido recebido {fromCity}!",
      "Um cliente {inCity} fez uma compra.",
      "Pedido recebido {fromCity}.",
      "{name} acabou de finalizar o pedido.",
      "Alguém {inCity} concluiu uma compra.",
    ],
  },

  hu: {
    names: ["János", "Anna", "László", "Katalin", "Péter", "Eszter", "Gábor", "Zsófia", "András", "Réka", "Balázs", "Nóra"],
    fromCities: [
      "Budapestről", "Szegedről", "Debrecenből", "Pécsről", "Miskolcról",
      "Győrből", "Szolnokról", "Kecskemétről", "Nyíregyházáról", "Székesfehérvárról"
    ],
    inCities: [
      "Budapesten", "Szegeden", "Debrecenben", "Pécsen", "Miskolcon",
      "Győrben", "Szolnokon", "Kecskeméten", "Nyíregyházán", "Székesfehérváron"
    ],
    templates: [
      "{name} {fromCity} most vásárolt.",
      "Valaki {inCity} most adott le egy rendelést.",
      "Új rendelés érkezett {fromCity}!",
      "Vásárló {inCity} vásárolt.",
      "{name} most fejezte be a vásárlást.",
      "Rendelés {fromCity} beérkezett.",
      "Pár perce teljesült egy vásárlás.",
      "{name} most leadott egy rendelést.",
    ],
  },

  de: {
    names: ["Johann", "Emma", "Lukas", "Sophie", "Leon", "Mia", "Paul", "Lea", "Felix", "Anna", "Jonas", "Laura"],
    fromCities: [
      "aus Berlin", "aus Hamburg", "aus München", "aus Köln", "aus Frankfurt",
      "aus Stuttgart", "aus Düsseldorf", "aus Dresden", "aus Leipzig", "aus Hannover"
    ],
    inCities: [
      "in Berlin", "in Hamburg", "in München", "in Köln", "in Frankfurt",
      "in Stuttgart", "in Düsseldorf", "in Dresden", "in Leipzig", "in Hannover"
    ],
    templates: [
      "{name} {fromCity} hat gerade einen Einkauf abgeschlossen.",
      "Jemand {inCity} hat gerade eine Bestellung aufgegeben.",
      "Neue Bestellung {fromCity} erhalten!",
      "Kunde {inCity} hat einen Einkauf abgeschlossen.",
      "{name} hat soeben ausgecheckt.",
      "Bestellung {fromCity} erhalten.",
      "Vor ein paar Minuten wurde ein Einkauf abgeschlossen.",
      "{name} hat gerade eine Bestellung aufgegeben.",
    ],
  },

  fr: {
    names: ["Jean", "Emma", "Luc", "Sophie", "Pierre", "Marie", "Louis", "Léa", "Thomas", "Julie", "Hugo", "Camille"],
    fromCities: [
      "de Paris", "de Lyon", "de Marseille", "de Toulouse", "de Nice",
      "de Bordeaux", "de Lille", "de Nantes", "de Strasbourg", "de Bruxelles", "de Montréal"
    ],
    inCities: [
      "à Paris", "à Lyon", "à Marseille", "à Toulouse", "à Nice",
      "à Bordeaux", "à Lille", "à Nantes", "à Strasbourg", "à Bruxelles", "à Montréal"
    ],
    templates: [
      "{name} {fromCity} vient de réaliser un achat.",
      "Quelqu’un {inCity} vient de passer une commande.",
      "Nouvelle commande reçue {fromCity} !",
      "Client {inCity} a réalisé un achat.",
      "{name} vient de finaliser sa commande.",
      "Commande reçue {fromCity}.",
      "Un achat a été effectué il y a quelques minutes.",
      "Commande passée {inCity}.",
    ],
  },

  it: {
    names: ["Giovanni", "Emma", "Luca", "Sofia", "Marco", "Giulia", "Matteo", "Chiara", "Alessandro", "Martina", "Leonardo", "Aurora"],
    fromCities: [
      "da Roma", "da Milano", "da Napoli", "da Torino", "da Palermo",
      "da Firenze", "da Bologna", "da Genova", "da Verona", "da Venezia"
    ],
    inCities: [
      "a Roma", "a Milano", "a Napoli", "a Torino", "a Palermo",
      "a Firenze", "a Bologna", "a Genova", "a Verona", "a Venezia"
    ],
    templates: [
      "{name} {fromCity} ha appena effettuato un acquisto.",
      "Qualcuno {inCity} ha appena fatto un ordine.",
      "{name} ha completato un acquisto pochi minuti fa.",
      "Nuovo ordine ricevuto {fromCity}!",
      "Un cliente {inCity} ha effettuato un acquisto.",
      "Ordine ricevuto {fromCity}.",
      "{name} ha appena completato il suo ordine.",
      "Qualcuno {inCity} ha concluso un acquisto.",
    ],
  },

  ru: {
    names: ["Иван", "Анна", "Мария", "Андрей", "Олег", "София", "Алексей", "Елена", "Дмитрий", "Наталья", "Сергей", "Ольга"],
    fromCities: [
      "из Москвы", "из Санкт‑Петербурга", "из Екатеринбурга", "из Новосибирска", "из Казани",
      "из Самары", "из Уфы", "из Ростова-на-Дону", "из Нижнего Новгорода", "из Краснодара"
    ],
    inCities: [
      "в Москве", "в Санкт‑Петербурге", "в Екатеринбурге", "в Новосибирске", "в Казани",
      "в Самаре", "в Уфе", "в Ростове-на-Дону", "в Нижнем Новгороде", "в Краснодаре"
    ],
    templates: [
      "{name} {fromCity} только что совершил(а) покупку.",
      "Кто-то {inCity} только что сделал заказ.",
      "Новый заказ {fromCity}!",
      "Заказ получен {fromCity}.",
      "Клиент {inCity} завершил покупку.",
      "Покупка была оформлена несколько минут назад.",
      "{name} только что оформил(а) заказ.",
      "Заказ {inCity} подтверждён.",
    ],
  },

  zh: {
    names: ["李先生", "王女士", "刘先生", "张女士", "陈先生", "赵女士", "杨先生", "周女士", "吴先生", "郑女士"],
    fromCities: [
      "来自北京", "来自上海", "来自广州", "来自深圳", "来自成都",
      "来自重庆", "来自杭州", "来自武汉", "来自南京", "来自西安"
    ],
    inCities: [
      "在北京", "在上海", "在广州", "在深圳", "在成都",
      "在重庆", "在杭州", "在武汉", "在南京", "在西安"
    ],
    templates: [
      "{name}{inCity}完成了购买。",
      "有人{inCity}刚刚下单。",
      "新订单{fromCity}！",
      "{fromCity}的订单已收到。",
      "{name}刚刚完成结账。",
      "{inCity}的用户完成了购买。",
      "几分钟前完成了一笔购买。",
      "我们已收到{fromCity}的订单。",
    ],
  },

  pl: {
    names: ["Jan", "Anna", "Marek", "Zofia", "Piotr", "Maria", "Paweł", "Katarzyna", "Michał", "Agnieszka", "Tomasz", "Ewa"],
    fromCities: [
      "z Warszawy", "z Krakowa", "z Wrocławia", "z Poznania", "z Gdańska",
      "z Łodzi", "z Bydgoszczy", "ze Szczecina", "z Lublina", "z Katowic"
    ],
    inCities: [
      "w Warszawie", "w Krakowie", "we Wrocławiu", "w Poznaniu", "w Gdańsku",
      "w Łodzi", "w Bydgoszczy", "w Szczecinie", "w Lublinie", "w Katowicach"
    ],
    templates: [
      "{name} {fromCity} właśnie dokonał zakupu.",
      "Ktoś {inCity} właśnie złożył zamówienie.",
      "Nowe zamówienie {fromCity}!",
      "Otrzymano zamówienie {fromCity}.",
      "Klient {inCity} dokonał zakupu.",
      "Zakup zrealizowano kilka minut temu.",
      "{name} właśnie sfinalizował zamówienie.",
      "Zamówienie {inCity} zostało złożone.",
    ],
  },

  tr: {
    names: ["Ahmet", "Elif", "Mehmet", "Zeynep", "Ali", "Ayşe", "Mustafa", "Fatma", "Emre", "Esra", "Can", "Buse"],
    fromCities: [
      "İstanbul'dan", "Ankara'dan", "İzmir'den", "Bursa'dan", "Adana'dan",
      "Antalya'dan", "Konya'dan", "Gaziantep'ten", "Samsun'dan", "Eskişehir'den"
    ],
    inCities: [
      "İstanbul'da", "Ankara'da", "İzmir'de", "Bursa'da", "Adana'da",
      "Antalya'da", "Konya'da", "Gaziantep'te", "Samsun'da", "Eskişehir'de"
    ],
    templates: [
      "{name} {fromCity} az önce alışveriş yaptı.",
      "Birisi {inCity} az önce sipariş verdi.",
      "{fromCity} yeni sipariş alındı!",
      "{inCity} bir müşteri alışveriş yaptı.",
      "{name} az önce siparişini tamamladı.",
      "Birkaç dakika önce bir alışveriş tamamlandı.",
      "Sipariş {fromCity} alındı.",
      "Birisi {inCity} alışverişi tamamladı.",
    ],
  },

  ro: {
    names: ["Ion", "Ana", "Mihai", "Sofia", "Andrei", "Maria", "Alexandru", "Elena", "Cristian", "Ioana", "Radu", "Gabriela"],
    fromCities: [
      "din București", "din Cluj", "din Iași", "din Timișoara", "din Brașov",
      "din Constanța", "din Craiova", "din Sibiu", "din Oradea", "din Pitești"
    ],
    inCities: [
      "în București", "în Cluj", "în Iași", "în Timișoara", "în Brașov",
      "în Constanța", "în Craiova", "în Sibiu", "în Oradea", "în Pitești"
    ],
    templates: [
      "{name} {fromCity} tocmai a finalizat o achiziție.",
      "Cineva {inCity} tocmai a plasat o comandă.",
      "Comandă nouă primită {fromCity}!",
      "Client {inCity} a realizat o achiziție.",
      "{name} tocmai și-a finalizat comanda.",
      "O achiziție a fost realizată acum câteva minute.",
      "Comandă primită {fromCity}.",
      "Comanda {inCity} a fost plasată.",
    ],
  },

  ja: {
    names: ["佐藤さん", "鈴木さん", "高橋さん", "田中さん", "伊藤さん", "山本さん", "小林さん", "吉田さん", "佐々木さん", "山田さん"],
    fromCities: [
      "東京からの", "大阪からの", "名古屋からの", "札幌からの", "福岡からの",
      "神戸からの", "京都からの", "横浜からの", "仙台からの", "広島からの"
    ],
    inCities: [
      "東京で", "大阪で", "名古屋で", "札幌で", "福岡で",
      "神戸で", "京都で", "横浜で", "仙台で", "広島で"
    ],
    templates: [
      "{name}が購入を完了しました。",
      "誰かが{inCity}注文を完了しました。",
      "{fromCity}新しい注文がありました！",
      "{name}がチェックアウトしました。",
      "{inCity}お客様が購入を完了しました。",
      "数分前に購入が完了しました。",
      "{fromCity}注文を受け取りました。",
      "注文が{inCity}行われました。",
    ],
  },

  ko: {
    names: ["김씨", "박씨", "이씨", "최씨", "정씨", "강씨", "조씨", "윤씨", "장씨", "임씨"],
    fromCities: [
      "서울에서", "부산에서", "인천에서", "대구에서", "광주에서",
      "대전에서", "울산에서", "수원에서", "창원에서", "청주에서"
    ],
    inCities: [
      "서울에서", "부산에서", "인천에서", "대구에서", "광주에서",
      "대전에서", "울산에서", "수원에서", "창원에서", "청주에서"
    ],
    templates: [
      "{name}가 구매를 완료했습니다.",
      "누군가가 {inCity} 주문을 완료했습니다.",
      "새로운 주문이 {fromCity} 접수되었습니다!",
      "{inCity} 고객이 구매를 완료했습니다.",
      "{name}가 방금 체크아웃했습니다.",
      "몇 분 전에 구매가 완료되었습니다.",
      "주문이 {fromCity} 접수되었습니다.",
      "{inCity} 주문이 완료되었습니다.",
    ],
  },

  ar: {
    names: ["محمد", "ليلى", "أحمد", "سارة", "خالد", "فاطمة", "يوسف", "ندى", "عمر", "مريم"],
    fromCities: [
      "من القاهرة", "من الرياض", "من دبي", "من جدة", "من الدار البيضاء",
      "من عمان", "من بيروت", "من الجزائر", "من الدوحة", "من تونس"
    ],
    inCities: [
      "في القاهرة", "في الرياض", "في دبي", "في جدة", "في الدار البيضاء",
      "في عمان", "في بيروت", "في الجزائر", "في الدوحة", "في تونس"
    ],
    templates: [
      "{name} أتم عملية الشراء الآن.",
      "شخص {inCity} أتم الطلب الآن.",
      "تم استلام طلب جديد {fromCity}!",
      "عميل {inCity} أتم عملية الشراء.",
      "{name} أنهى طلبه الآن.",
      "تم إكمال عملية شراء قبل دقائق قليلة.",
      "تم استلام الطلب {fromCity}.",
      "تم إتمام عملية شراء {inCity}.",
    ],
  },

  nl: {
    names: ["Jan", "Emma", "Lars", "Sophie", "Pieter", "Anna", "Thomas", "Laura", "Daan", "Lisa", "Bram", "Sara"],
    fromCities: [
      "uit Amsterdam", "uit Rotterdam", "uit Utrecht", "uit Eindhoven", "uit Groningen",
      "uit Maastricht", "uit Den Haag", "uit Nijmegen", "uit Haarlem", "uit Breda"
    ],
    inCities: [
      "in Amsterdam", "in Rotterdam", "in Utrecht", "in Eindhoven", "in Groningen",
      "in Maastricht", "in Den Haag", "in Nijmegen", "in Haarlem", "in Breda"
    ],
    templates: [
      "{name} {fromCity} heeft net een aankoop gedaan.",
      "Iemand {inCity} heeft zojuist een bestelling geplaatst.",
      "Nieuwe bestelling ontvangen {fromCity}!",
      "Klant {inCity} heeft een aankoop gedaan.",
      "{name} heeft zojuist uitgecheckt.",
      "Bestelling ontvangen {fromCity}.",
      "Een paar minuten geleden is er een aankoop voltooid.",
      "Bestelling geplaatst {inCity}.",
    ],
  },

  ge: {
    names: ["გიორგი", "ნინო", "ლუკა", "მარიამი", "დათო", "სალომე", "ირაკლი", "თათია", "სანდრო", "ელენე"],
    fromCities: [
      "თბილისიდან", "ბათუმიდან", "ქუთაისიდან", "რუსთავიდან", "ზუგდიდიდან",
      "გორიდან", "თელავიდან", "ქობულეთიდან", "ფოთიდან", "ახალციხიდან"
    ],
    inCities: [
      "თბილისში", "ბათუმში", "ქუთაისში", "რუსთავში", "ზუგდიდში",
      "გორში", "თელავში", "ქობულეთში", "ფოთში", "ახალციხეში"
    ],
    templates: [
      "{name} {fromCity} ახლახან შეიძინა პროდუქტი.",
      "ვიღაცა {inCity} ახლახან გააკეთა შეკვეთა.",
      "ახალი შეკვეთა მიღებულია {fromCity}!",
      "კლიენტმა {inCity} შეიძინა პროდუქტი.",
      "{name}-მა ახლახან დაასრულა შეკვეთა.",
      "რამდენიმე წუთის წინ შეძენა დასრულდა.",
      "შეკვეთა {fromCity} მიღებულია.",
      "შეკვეთა გაფორმდა {inCity}.",
    ],
  },

  dz: {
    names: ["أحمد", "ليلى", "يوسف", "فاطمة", "خالد", "سارة", "عمر", "نادية", "كريم", "مريم"],
    fromCities: [
      "من الجزائر", "من وهران", "من قسنطينة", "من عنابة", "من سطيف",
      "من بجاية", "من تلمسان", "من باتنة", "من البليدة", "من تيزي وزو"
    ],
    inCities: [
      "في الجزائر", "في وهران", "في قسنطينة", "في عنابة", "في سطيف",
      "في بجاية", "في تلمسان", "في باتنة", "في البليدة", "في تيزي وزو"
    ],
    templates: [
      "{name} أتم عملية الشراء الآن.",
      "شخص {inCity} أتم الطلب الآن.",
      "تم استلام طلب جديد {fromCity}!",
      "عميل {inCity} أتم عملية الشراء.",
      "{name} أنهى طلبه الآن.",
      "تم إكمال عملية شراء قبل دقائق قليلة.",
      "تم استلام الطلب {fromCity}.",
      "تم إتمام عملية شراء {inCity}.",
    ],
  },

  bg: {
    names: ["Иван", "Мария", "Георги", "Елена", "Николай", "Анна", "Димитър", "Виктория", "Петър", "София"],
    fromCities: [
      "от София", "от Пловдив", "от Варна", "от Бургас", "от Русе",
      "от Стара Загора", "от Плевен", "от Благоевград", "от Велико Търново", "от Шумен"
    ],
    inCities: [
      "в София", "в Пловдив", "в Варна", "в Бургас", "в Русе",
      "в Стара Загора", "в Плевен", "в Благоевград", "в Велико Търново", "в Шумен"
    ],
    templates: [
      "{name} {fromCity} току-що направи покупка.",
      "Някой {inCity} току-що направи поръчка.",
      "Нова поръчка получена {fromCity}!",
      "Клиент {inCity} направи покупка.",
      "{name} току-що завърши поръчката.",
      "Покупка беше направена преди няколко минути.",
      "Поръчка получена {fromCity}.",
      "Поръчка {inCity} беше направена.",
    ],
  },
  pl: {
    names: ["Jan", "Emma", "Kuba", "Zofia", "Oliwier", "Ava", "Natan", "Maja", "Łukasz", "Izabela", "Eryk", "Karolina", "Jakub", "Amelia", "Beniamin", "Emilia"],
    fromCities: [
      "z Warszawy", "z Berlina", "z Paryża", "z Madrytu", "z Rzymu", "z Nowego Jorku",
      "z Toronto", "z Sydney", "z Dublina", "z Amsterdamu", "z Wiednia", "z Zurychu"
    ],
    inCities: [
      "w Warszawie", "w Berlinie", "w Paryżu", "w Madrycie", "w Rzymie", "w Nowym Jorku",
      "w Toronto", "w Sydney", "w Dublinie", "w Amsterdamie", "w Wiedniu", "w Zurychu"
    ],
    templates: [
      "{name} {fromCity} właśnie dokonał zakupu.",
      "Ktoś {inCity} właśnie złożył zamówienie.",
      "{name} zakończył zakup kilka minut temu.",
      "Nowe zamówienie otrzymane {fromCity}!",
      "{name} właśnie złożył zamówienie.",
      "Klient {inCity} dokonał zakupu.",
      "{name} właśnie sfinalizował zamówienie.",
      "Zamówienie otrzymane {fromCity}.",
    ],
  },
  
  // Added comprehensive European languages
  cs: {
    names: ["Jan", "Eva", "Petr", "Lucie", "Jiří", "Anna", "Tomáš", "Marie", "Jakub", "Tereza"],
    fromCities: ["z Prahy", "z Brna", "z Ostravy", "z Plzně", "z Liberce", "z Olomouce"],
    inCities: ["v Praze", "v Brně", "v Ostravě", "v Plzni", "v Liberci", "v Olomouci"],
    templates: [
      "{name} {fromCity} právě uskutečnil nákup.",
      "Někdo {inCity} právě vytvořil objednávku.",
      "Nová objednávka přijata {fromCity}!",
      "Zákazník {inCity} uskutečnil nákup.",
      "{name} právě dokončil objednávku.",
      "Objednávka přijata {fromCity}.",
      "{name} dokončil nákup před pár minutami.",
      "Objednávka {inCity} byla vytvořena.",
    ],
  },
  sk: {
    names: ["Ján", "Eva", "Peter", "Lucia", "Marek", "Anna", "Tomáš", "Mária", "Jakub", "Katarína"],
    fromCities: ["z Bratislavy", "z Košíc", "zo Žiliny", "z Prešova", "z Nitry", "z Trnavy"],
    inCities: ["v Bratislave", "v Košiciach", "v Žiline", "v Prešove", "v Nitre", "v Trnave"],
    templates: [
      "{name} {fromCity} práve vykonal nákup.",
      "Niekto {inCity} práve vytvoril objednávku.",
      "Nová objednávka prijatá {fromCity}!",
      "Zákazník {inCity} uskutočnil nákup.",
      "{name} práve dokončil objednávku.",
      "Objednávka prijatá {fromCity}.",
      "Nákup bol dokončený pred pár minútami.",
      "Objednávka {inCity} bola vytvorená.",
    ],
  },
  sl: {
    names: ["Janez", "Ana", "Luka", "Maja", "Matej", "Nina", "Marko", "Sara", "Aljaž", "Tina"],
    fromCities: ["iz Ljubljane", "iz Maribora", "iz Celja", "iz Kranja", "iz Kopra"],
    inCities: ["v Ljubljani", "v Mariboru", "v Celju", "v Kranju", "v Kopru"],
    templates: [
      "{name} {fromCity} je pravkar opravil nakup.",
      "Nekdo {inCity} je pravkar oddal naročilo.",
      "Novo naročilo prejeto {fromCity}!",
      "Stranka {inCity} je opravila nakup.",
      "{name} je pravkar zaključil naročilo.",
      "Naročilo prejeto {fromCity}.",
      "Nakup je bil zaključen pred nekaj minutami.",
      "Naročilo {inCity} je bilo ustvarjeno.",
    ],
  },
  hr: {
    names: ["Ivan", "Ana", "Marko", "Marija", "Petar", "Ivana", "Luka", "Sara", "Nikola", "Maja"],
    fromCities: ["iz Zagreba", "iz Splita", "iz Rijeke", "iz Osijeka", "iz Zadra"],
    inCities: ["u Zagrebu", "u Splitu", "u Rijeci", "u Osijeku", "u Zadru"],
    templates: [
      "{name} {fromCity} upravo je obavio kupnju.",
      "Netko {inCity} upravo je napravio narudžbu.",
      "Nova narudžba zaprimljena {fromCity}!",
      "Kupac {inCity} obavio je kupnju.",
      "{name} upravo je dovršio narudžbu.",
      "Narudžba zaprimljena {fromCity}.",
      "Kupnja je dovršena prije nekoliko minuta.",
      "Narudžba {inCity} je kreirana.",
    ],
  },
  bs: {
    names: ["Amir", "Amina", "Haris", "Lejla", "Emir", "Sara", "Adnan", "Maja", "Nermin", "Selma"],
    fromCities: ["iz Sarajeva", "iz Banje Luke", "iz Tuzle", "iz Zenice", "iz Mostara"],
    inCities: ["u Sarajevu", "u Banjoj Luci", "u Tuzli", "u Zenici", "u Mostaru"],
    templates: [
      "{name} {fromCity} upravo je izvršio kupovinu.",
      "Neko {inCity} upravo je napravio narudžbu.",
      "Nova narudžba primljena {fromCity}!",
      "Kupac {inCity} je obavio kupovinu.",
      "{name} upravo je završio narudžbu.",
      "Narudžba primljena {fromCity}.",
      "Kupovina je obavljena prije nekoliko minuta.",
      "Narudžba {inCity} je kreirana.",
    ],
  },
  sr: {
    names: ["Иван", "Ана", "Марко", "Марија", "Петар", "Ивана", "Лука", "Сара", "Никола", "Маја"],
    fromCities: ["из Београда", "из Новог Сада", "из Ниша", "из Крагујевца", "из Суботице"],
    inCities: ["у Београду", "у Новом Саду", "у Нишу", "у Крагујевцу", "у Суботици"],
    templates: [
      "{name} {fromCity} управо је обавио куповину.",
      "Неко {inCity} управо је направио поруџбину.",
      "Нова поруџбина примљена {fromCity}!",
      "Купац {inCity} је обавио куповину.",
      "{name} управо је завршио поруџбину.",
      "Поруџбина примљена {fromCity}.",
      "Куповина је завршена пре неколико минута.",
      "Поруџбина {inCity} је креирана.",
    ],
  },
  "sr-latn": {
    names: ["Ivan", "Ana", "Marko", "Marija", "Petar", "Ivana", "Luka", "Sara", "Nikola", "Maja"],
    fromCities: ["iz Beograda", "iz Novog Sada", "iz Niša", "iz Kragujevca", "iz Subotice"],
    inCities: ["u Beogradu", "u Novom Sadu", "u Nišu", "u Kragujevcu", "u Subotici"],
    templates: [
      "{name} {fromCity} upravo je obavio kupovinu.",
      "Neko {inCity} upravo je napravio porudžbinu.",
      "Nova porudžbina primljena {fromCity}!",
      "Kupac {inCity} je obavio kupovinu.",
      "{name} upravo je završio porudžbinu.",
      "Porudžbina primljena {fromCity}.",
      "Kupovina je završena pre nekoliko minuta.",
      "Porudžbina {inCity} je kreirana.",
    ],
  },
  mk: {
    names: ["Иван", "Ана", "Марко", "Марија", "Петар", "Елена", "Димитар", "Сара", "Никола", "Тамара"],
    fromCities: ["од Скопје", "од Битола", "од Куманово", "од Прилеп", "од Тетово"],
    inCities: ["во Скопје", "во Битола", "во Куманово", "во Прилеп", "во Тетово"],
    templates: [
      "{name} {fromCity} штотуку изврши купување.",
      "Некој {inCity} штотуку направи нарачка.",
      "Нова нарачка примена {fromCity}!",
      "Купувач {inCity} изврши купување.",
      "{name} штотуку ја заврши нарачката.",
      "Нарачка примена {fromCity}.",
      "Купувањето беше завршено пред неколку минути.",
      "Нарачка {inCity} е креирана.",
    ],
  },
  sq: {
    names: ["Arben", "Elira", "Besnik", "Ariana", "Enis", "Drita", "Luan", "Albana", "Erion", "Teuta"],
    fromCities: ["nga Tirana", "nga Durrësi", "nga Shkodra", "nga Prishtina", "nga Vlora"],
    inCities: ["në Tiranë", "në Durrës", "në Shkodër", "në Prishtinë", "në Vlorë"],
    templates: [
      "{name} {fromCity} sapo bëri një blerje.",
      "Dikush {inCity} sapo bëri një porosi.",
      "Porosi e re e pranuar {fromCity}!",
      "Një klient {inCity} bëri një blerje.",
      "{name} sapo përfundoi porosinë.",
      "Porosia u pranua {fromCity}.",
      "Blerja u përfundua para pak minutash.",
      "Porosia {inCity} u krijua.",
    ],
  },
  el: {
    names: ["Γιάννης", "Μαρία", "Νίκος", "Ελένη", "Κώστας", "Σοφία", "Πέτρος", "Άννα", "Δημήτρης", "Κατερίνα"],
    fromCities: ["από την Αθήνα", "από τη Θεσσαλονίκη", "από την Πάτρα", "από το Ηράκλειο", "από τη Λάρισα"],
    inCities: ["στην Αθήνα", "στη Θεσσαλονίκη", "στην Πάτρα", "στο Ηράκλειο", "στη Λάρισα"],
    templates: [
      "{name} {fromCity} μόλις ολοκλήρωσε μια αγορά.",
      "Κάποιος {inCity} μόλις έκανε μια παραγγελία.",
      "Νέα παραγγελία παραλήφθηκε {fromCity}!",
      "Πελάτης {inCity} έκανε μια αγορά.",
      "{name} μόλις ολοκλήρωσε την παραγγελία του.",
      "Παραγγελία παραλήφθηκε {fromCity}.",
      "Μια αγορά ολοκληρώθηκε πριν από λίγα λεπτά.",
      "Η παραγγελία {inCity} δημιουργήθηκε.",
    ],
  },
  et: {
    names: ["Jaan", "Maarja", "Peeter", "Katrin", "Tanel", "Liis", "Mart", "Anu", "Priit", "Evelin"],
    fromCities: ["Tallinnast", "Tartust", "Narvast", "Pärnust", "Kohtla-Järvelt"],
    inCities: ["Tallinnas", "Tartus", "Narvas", "Pärnus", "Kohtla-Järvel"],
    templates: [
      "{name} {fromCity} just sooritas ostu.",
      "Keegi {inCity} just esitas tellimuse.",
      "Uus tellimus vastu võetud {fromCity}!",
      "Klient {inCity} sooritas ostu.",
      "{name} just lõpetas tellimuse.",
      "Tellimus vastu võetud {fromCity}.",
      "Ost sooritati paar minutit tagasi.",
      "Tellimus {inCity} on loodud.",
    ],
  },
  lv: {
    names: ["Jānis", "Anna", "Edgars", "Laura", "Mārtiņš", "Elīna", "Rihards", "Kristīne", "Artūrs", "Ilze"],
    fromCities: ["no Rīgas", "no Daugavpils", "no Liepājas", "no Jelgavas", "no Ventspils"],
    inCities: ["Rīgā", "Daugavpilī", "Liepājā", "Jelgavā", "Ventspilī"],
    templates: [
      "{name} {fromCity} tikko veica pirkumu.",
      "Kāds {inCity} tikko veica pasūtījumu.",
      "Jauns pasūtījums saņemts {fromCity}!",
      "Klients {inCity} veica pirkumu.",
      "{name} tikko pabeidza pasūtījumu.",
      "Pasūtījums saņemts {fromCity}.",
      "Pirkums tika pabeigts pirms dažām minūtēm.",
      "Pasūtījums {inCity} tika izveidots.",
    ],
  },
  lt: {
    names: ["Jonas", "Agnė", "Mantas", "Eglė", "Tomas", "Ieva", "Paulius", "Gabija", "Lukas", "Laura"],
    fromCities: ["iš Vilniaus", "iš Kauno", "iš Klaipėdos", "iš Šiaulių", "iš Panevėžio"],
    inCities: ["Vilniuje", "Kaune", "Klaipėdoje", "Šiauliuose", "Panevėžyje"],
    templates: [
      "{name} {fromCity} ką tik atliko pirkimą.",
      "Kažkas {inCity} ką tik pateikė užsakymą.",
      "Naujas užsakymas gautas {fromCity}!",
      "Klientas {inCity} atliko pirkimą.",
      "{name} ką tik baigė užsakymą.",
      "Užsakymas gautas {fromCity}.",
      "Pirkimas baigtas prieš kelias minutes.",
      "Užsakymas {inCity} sukurtas.",
    ],
  },
  fi: {
    names: ["Mikko", "Anna", "Jari", "Emilia", "Juha", "Laura", "Antti", "Sanna", "Timo", "Noora"],
    fromCities: ["Helsingistä", "Tampereelta", "Turusta", "Oulusta", "Espoosta"],
    inCities: ["Helsingissä", "Tampereella", "Turussa", "Oulussa", "Espoossa"],
    templates: [
      "{name} {fromCity} teki juuri ostoksen.",
      "Joku {inCity} teki juuri tilauksen.",
      "Uusi tilaus vastaanotettu {fromCity}!",
      "Asiakas {inCity} teki ostoksen.",
      "{name} juuri viimeisteli tilauksen.",
      "Tilaus vastaanotettu {fromCity}.",
      "Ostos tehtiin muutama minuutti sitten.",
      "Tilaus {inCity} luotiin.",
    ],
  },
  sv: {
    names: ["Johan", "Emma", "Lars", "Sofia", "Erik", "Anna", "Karl", "Elin", "Henrik", "Sara"],
    fromCities: ["från Stockholm", "från Göteborg", "från Malmö", "från Uppsala", "från Västerås"],
    inCities: ["i Stockholm", "i Göteborg", "i Malmö", "i Uppsala", "i Västerås"],
    templates: [
      "{name} {fromCity} gjorde precis ett köp.",
      "Någon {inCity} lade precis en beställning.",
      "Ny beställning mottagen {fromCity}!",
      "En kund {inCity} gjorde ett köp.",
      "{name} har precis slutfört sin beställning.",
      "Beställning mottagen {fromCity}.",
      "Ett köp slutfördes för några minuter sedan.",
      "Beställning {inCity} skapades.",
    ],
  },
  da: {
    names: ["Jens", "Emma", "Lars", "Sofia", "Mikkel", "Anna", "Peter", "Ida", "Nikolaj", "Sara"],
    fromCities: ["fra København", "fra Aarhus", "fra Odense", "fra Aalborg", "fra Esbjerg"],
    inCities: ["i København", "i Aarhus", "i Odense", "i Aalborg", "i Esbjerg"],
    templates: [
      "{name} {fromCity} foretog netop et køb.",
      "Nogen {inCity} lagde netop en ordre.",
      "Ny ordre modtaget {fromCity}!",
      "En kunde {inCity} foretog et køb.",
      "{name} har netop afsluttet sin ordre.",
      "Ordre modtaget {fromCity}.",
      "Et køb blev gennemført for få minutter siden.",
      "Ordre {inCity} blev oprettet.",
    ],
  },
  nb: {
    names: ["Per", "Emma", "Lars", "Sofie", "Anders", "Anna", "Ola", "Ingrid", "Henrik", "Kari"],
    fromCities: ["fra Oslo", "fra Bergen", "fra Trondheim", "fra Stavanger", "fra Drammen"],
    inCities: ["i Oslo", "i Bergen", "i Trondheim", "i Stavanger", "i Drammen"],
    templates: [
      "{name} {fromCity} gjorde nettopp et kjøp.",
      "Noen {inCity} la nettopp inn en bestilling.",
      "Ny bestilling mottatt {fromCity}!",
      "En kunde {inCity} gjorde et kjøp.",
      "{name} fullførte nettopp bestillingen.",
      "Bestilling mottatt {fromCity}.",
      "Et kjøp ble fullført for noen minutter siden.",
      "Bestilling {inCity} ble opprettet.",
    ],
  },
  nn: {
    names: ["Per", "Emma", "Lars", "Sofie", "Anders", "Anna", "Ola", "Ingrid", "Henrik", "Kari"],
    fromCities: ["frå Oslo", "frå Bergen", "frå Trondheim", "frå Stavanger", "frå Drammen"],
    inCities: ["i Oslo", "i Bergen", "i Trondheim", "i Stavanger", "i Drammen"],
    templates: [
      "{name} {fromCity} gjorde nettopp eit kjøp.",
      "Nokon {inCity} la nettopp inn ei bestilling.",
      "Ny bestilling motteken {fromCity}!",
      "Ein kunde {inCity} gjorde eit kjøp.",
      "{name} fullførte nettopp bestillinga.",
      "Bestilling motteken {fromCity}.",
      "Eit kjøp vart fullført for nokre minutt sidan.",
      "Bestilling {inCity} vart oppretta.",
    ],
  },
  is: {
    names: ["Jón", "Anna", "Guðmundur", "Guðrún", "Sigurður", "Kristín", "Einar", "Elín", "Björn", "Sara"],
    fromCities: ["frá Reykjavík", "frá Kópavogi", "frá Hafnarfirði", "frá Akureyri", "frá Garðabæ"],
    inCities: ["í Reykjavík", "í Kópavogi", "í Hafnarfirði", "í Akureyri", "í Garðabæ"],
    templates: [
      "{name} {fromCity} keypti nýlega.",
      "Einhver {inCity} lagði inn pöntun.",
      "Ný pöntun móttekin {fromCity}!",
      "Viðskiptavinur {inCity} keypti vöru.",
      "{name} lauk pöntun sinni rétt í þessu.",
      "Pöntun móttekin {fromCity}.",
      "Kaup voru kláruð fyrir fáeinum mínútum.",
      "Pöntun {inCity} var skráð.",
    ],
  },
  ga: {
    names: ["Seán", "Aoife", "Liam", "Saoirse", "Conor", "Niamh", "Patrick", "Ciara", "Cian", "Orla"],
    fromCities: ["ó Bhaile Átha Cliath", "ó Chorcaigh", "ó Luimneach", "ó Ghaillimh", "ó Bhéal Feirste"],
    inCities: ["i mBaile Átha Cliath", "i gCorcaigh", "i Luimneach", "i nGaillimh", "i mBéal Feirste"],
    templates: [
      "Thug {name} {fromCity} ceannach díreach anois.",
      "Rinne duine {inCity} ordú díreach anois.",
      "Ordú nua faighte {fromCity}!",
      "Rinne custaiméir {inCity} ceannach.",
      "Chríochnaigh {name} a ordú díreach anois.",
      "Ordú faighte {fromCity}.",
      "Críochnaíodh ceannach cúpla nóiméad ó shin.",
      "Cruthaíodh ordú {inCity}.",
    ],
  },
  cy: {
    names: ["Dafydd", "Carys", "Rhys", "Megan", "Gareth", "Lowri", "Owain", "Ffion", "Iwan", "Nia"],
    fromCities: ["o Gaerdydd", "o Fangor", "o Abertawe", "o Wrecsam", "o Gasnewydd"],
    inCities: ["yng Nghaerdydd", "yng Nghaerfyrddin", "yn Abertawe", "yn Wrecsam", "yn Gasnewydd"],
    templates: [
      "Gwnaeth {name} {fromCity} bryniant newydd.",
      "Gwnaeth rhywun {inCity} archeb nawr.",
      "Archeb newydd wedi'i dderbyn {fromCity}!",
      "Gwnaeth cwsmer {inCity} bryniant.",
      "Gorffennodd {name} ei archeb newydd nawr.",
      "Archeb wedi'i derbyn {fromCity}.",
      "Cwblhawyd pryniant ychydig funudau yn ôl.",
      "Crëwyd archeb {inCity}.",
    ],
  },
  gd: {
    names: ["Seumas", "Màiri", "Iain", "Eilidh", "Calum", "Anna", "Alasdair", "Isla", "Ruairidh", "Heather"],
    fromCities: ["à Dùn Èideann", "à Glaschu", "à Inbhir Nis", "à Peairt", "à Dùn Dè"],
    inCities: ["ann an Dùn Èideann", "ann an Glaschu", "ann an Inbhir Nis", "ann am Peairt", "ann an Dùn Dè"],
    templates: [
      "Rinn {name} {fromCity} ceannach an-dràsta fhèin.",
      "Rinn cuideigin {inCity} òrdugh an-dràsta.",
      "Òrdugh ùr air fhaighinn {fromCity}!",
      "Rinn neach-ceannach {inCity} ceannach.",
      "Chrìochnaich {name} an t-òrdugh aige/aice.",
      "Chaidh òrdugh fhaighinn {fromCity}.",
      "Chaidh ceannach a chrìochnachadh o chionn beagan mhionaidean.",
      "Chaidh òrdugh {inCity} a chruthachadh.",
    ],
  },
  mt: {
    names: ["Joseph", "Maria", "Liam", "Emma", "Matthew", "Sofia", "Daniel", "Nicole", "Luke", "Giulia"],
    fromCities: ["minn Valletta", "minn Birkirkara", "minn Mosta", "minn Qormi", "minn Żabbar"],
    inCities: ["f’Valletta", "f’Birkirkara", "f’Mosta", "f’Qormi", "f’Żabbar"],
    templates: [
      "{name} {fromCity} għamel xirja issa.",
      "Xi ħadd {inCity} għamel ordni issa.",
      "Ordni ġdida riċevuta {fromCity}!",
      "Klijent {inCity} għamel xirja.",
      "{name} għalaq l-ordni tiegħu/tagħha issa.",
      "Ordni riċevuta {fromCity}.",
      "Xirja ġiet konkluża ftit minuti ilu.",
      "Ordni {inCity} inħolqot.",
    ],
  },
  ca: {
    names: ["Jordi", "Laia", "Marc", "Núria", "Pau", "Clara", "Oriol", "Marta", "Pol", "Anna"],
    fromCities: ["de Barcelona", "de Girona", "de Tarragona", "de Lleida", "de Sabadell"],
    inCities: ["a Barcelona", "a Girona", "a Tarragona", "a Lleida", "a Sabadell"],
    templates: [
      "{name} {fromCity} acaba de fer una compra.",
      "Algú {inCity} acaba de fer una comanda.",
      "Nova comanda rebuda {fromCity}!",
      "Un client {inCity} ha fet una compra.",
      "{name} acaba de finalitzar la seva comanda.",
      "Comanda rebuda {fromCity}.",
      "S’ha completat una compra fa pocs minuts.",
      "S’ha creat una comanda {inCity}.",
    ],
  },
  gl: {
    names: ["Xoán", "María", "Diego", "Lucía", "Manuel", "Noa", "Pablo", "Sara", "Iago", "Antía"],
    fromCities: ["de A Coruña", "de Vigo", "de Ourense", "de Lugo", "de Santiago"],
    inCities: ["na Coruña", "en Vigo", "en Ourense", "en Lugo", "en Santiago"],
    templates: [
      "{name} {fromCity} acaba de realizar unha compra.",
      "Alguén {inCity} acaba de facer un pedido.",
      "Novo pedido recibido {fromCity}!",
      "Un cliente {inCity} realizou unha compra.",
      "{name} acaba de finalizar o seu pedido.",
      "Pedido recibido {fromCity}.",
      "Realizouse unha compra hai uns minutos.",
      "Creouse un pedido {inCity}.",
    ],
  },
  eu: {
    names: ["Iker", "Ane", "Unai", "Nerea", "Mikel", "Leire", "Jon", "Maite", "Asier", "June"],
    fromCities: ["Bilbotik", "Donostiatik", "Gasteiztik", "Iruñetik", "Getxotik"],
    inCities: ["Bilbon", "Donostian", "Gasteizen", "Iruñean", "Getxon"],
    templates: [
      "{name} {fromCity} oraintxe erosketa bat egin du.",
      "Norbaitek {inCity} eskaera egin berri du.",
      "Eskaera berria jaso da {fromCity}!",
      "Bezero batek {inCity} erosketa egin du.",
      "{name}k bere eskaera bukatu berri du.",
      "Eskaera jaso da {fromCity}.",
      "Duela minutu batzuk erosketa bat burutu da.",
      "Eskaera {inCity} sortu da.",
    ],
  },
  uk: {
    names: ["Олена", "Іван", "Марія", "Андрій", "Софія", "Олександр", "Катерина", "Михайло", "Наталія", "Богдан"],
    fromCities: ["з Києва", "зі Львова", "з Харкова", "з Одеси", "з Дніпра"],
    inCities: ["у Києві", "у Львові", "у Харкові", "в Одесі", "у Дніпрі"],
    templates: [
      "{name} {fromCity} щойно оформив(-ла) замовлення.",
      "Хтось {inCity} щойно здійснив покупку.",
      "Нове замовлення {fromCity}!",
      "Отримано замовлення {fromCity}.",
      "Клієнт {inCity} щойно завершив покупку.",
      "Покупку здійснено кілька хвилин тому.",
      "{name} щойно завершив(-ла) покупку.",
      "Замовлення {inCity} підтверджено.",
    ],
  },
  be: {
    names: ["Аляксей", "Марыя", "Іван", "Алена", "Дзмітрый", "Ганна", "Андрэй", "Тацяна", "Сяргей", "Наталля"],
    fromCities: ["з Мінска", "з Гродна", "з Брэста", "з Віцебска", "з Магілёва"],
    inCities: ["у Мінску", "у Гродне", "у Брэсце", "у Віцебску", "у Магілёве"],
    templates: [
      "{name} {fromCity} толькі што зрабіў(ла) пакупку.",
      "Нехта {inCity} толькі што аформіў заказ.",
      "Новы заказ атрыманы {fromCity}!",
      "Кліент {inCity} зрабіў пакупку.",
      "{name} толькі што завяршыў(ла) заказ.",
      "Заказ атрыманы {fromCity}.",
      "Пакупка была зроблена некалькі хвілін таму.",
      "Заказ {inCity} быў аформлены.",
    ],
  },
};

// Підтримувані коди мов
const allowedLangs = Object.keys(i18nData);

// Створюємо рівно 40 унікальних повідомлень для мови
function buildMessages(lang, count = 40) {
  const data = i18nData[lang];
  const messages = new Set();
  let i = 0;
  while (messages.size < count) {
    const t = data.templates[i % data.templates.length];
    const name = data.names[i % data.names.length];
    const fromCity = data.fromCities[i % data.fromCities.length];
    const inCity = data.inCities[i % data.inCities.length];

    let msg = t
      .replace("{name}", name)
      .replace("{fromCity}", fromCity)
      .replace("{inCity}", inCity);

    messages.add(msg);
    i++;
    if (i > 2000) break; // захист від нескінченного циклу
  }
  return Array.from(messages);
}

// Фінальний об'єкт: по 40 фраз на кожну мову
const notifications = Object.fromEntries(
  allowedLangs.map((l) => [l, buildMessages(l, 40)])
);

const cartSVG =
  `<svg width="24" height="24" fill="none" class="cart-icon" viewBox="0 0 24 24">
    <circle cx="9" cy="21" r="1.5" fill="#d32f2f"/>
    <circle cx="19" cy="21" r="1.5" fill="#d32f2f"/>
    <path d="M7 6h15l-1.68 8.39a2 2 0 0 1-1.98 1.61H8.12a2 2 0 0 1-1.98-1.75L4.23 3.7A1 1 0 0 0 3.26 3H1" stroke="#d32f2f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>`;

const popup = document.getElementById("popup_ap");
const popupText = popup?.querySelector('.popup_ap-text');
const cartIcon = popup?.querySelector('.cart-icon');

let userLang = (document.documentElement.lang || 'en').toLowerCase();

function getNotificationsByLang(lang) {
  if (!lang) return notifications['en'];
  if (notifications[lang]) return notifications[lang];

  const base = lang.split('-')[0];
  if (notifications[base]) return notifications[base];

  const aliasMap = {
    'uk': 'ua', 'cz': 'cs', 'gr': 'el', 'pt-br': 'pt', 'pt-pt': 'pt',
    'es-es': 'es', 'es-mx': 'es', 'no': 'nb', 'sr-latn': 'sr'
  };
  const alias = aliasMap[lang] || aliasMap[base];
  if (alias && notifications[alias]) return notifications[alias];

  return notifications['en'];
}

function showPopup() {
  const arr = getNotificationsByLang(userLang);
  const randomMsg = arr[Math.floor(Math.random() * arr.length)];
  if (cartIcon) cartIcon.innerHTML = cartSVG;
  if (popupText) popupText.textContent = randomMsg;
  if (popup) {
    popup.classList.add("show");
    setTimeout(() => popup.classList.remove("show"), 4000);
  }
}

setTimeout(showPopup, 2000);
setInterval(showPopup, 20000);