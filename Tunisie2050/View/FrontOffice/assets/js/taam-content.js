/* Taam Bledi – editorial content (FR / EN / AR).
 * Everything the "extra" features display lives here, so it can be reviewed and corrected in one place.
 * ⚠ Statuses of varieties are editorial ("at risk of being lost"), NOT an official red list:
 *    validate them with INRAT / the Banque Nationale de Gènes before presenting them as facts. */
(function () {
  const L = (fr, en, ar) => ({ fr, en, ar });

  /* ---------------- Crops ---------------- */
  // `fr` must match the crop names used by the Projection data (Tunisie2050 module) so threats can be linked.
  const crops = [
    { id: 'olivier', emoji: '🫒', color: '#8a9a3b', fr: 'Olivier', en: 'Olive', ar: 'الزيتون',
      regions: ['TN-61', 'TN-41', 'TN-82', 'TN-51'], varieties: ['gerboui', 'oueslati'],
      history: L("L'olivier est cultivé ici depuis l'Antiquité : l'agronome carthaginois Magon a écrit un célèbre traité d'agriculture, et l'Afrique romaine exportait d'importantes quantités d'huile d'olive.",
                "Olive growing here goes back to antiquity: the Carthaginian agronomist Mago wrote a famous farming treatise, and Roman Africa exported large amounts of olive oil.",
                "زراعة الزيتون هنا قديمة قدم العصور القديمة: فقد ألّف المهندس الفلاحي القرطاجي ماغون مؤلفًا شهيرًا في الفلاحة، وكانت إفريقيا الرومانية تصدّر كميات كبيرة من زيت الزيتون.") },
    { id: 'palmier', emoji: '🌴', color: '#b9822f', fr: 'Palmier dattier', en: 'Date palm', ar: 'نخيل التمر',
      regions: ['TN-72', 'TN-73', 'TN-71', 'TN-81'], varieties: ['kentichi', 'alig', 'horra'],
      history: L("L'oasis est un jardin à étages : le palmier fait de l'ombre aux arbres fruitiers, qui protègent à leur tour les cultures basses. « Deglet Nour » signifie « doigt de lumière ».",
                "The oasis is a layered garden: palms shade the fruit trees, which in turn protect the crops below. “Deglet Nour” means “finger of light”.",
                "الواحة حديقة متعددة الطبقات: النخيل يظلّل الأشجار المثمرة التي تحمي بدورها الزراعات السفلية. و«دقلة النور» تعني «إصبع النور».") },
    { id: 'ble_dur', emoji: '🌾', color: '#c9a227', fr: 'Blé dur', en: 'Durum wheat', ar: 'القمح الصلب',
      regions: ['TN-31', 'TN-32', 'TN-33', 'TN-34'], varieties: ['mahmoudi', 'jenah_khotifa'],
      history: L("Les céréales ont fait des plaines du nord le « grenier » de la province romaine d'Afrique. Le blé dur reste la base du couscous et des pâtes.",
                "Cereals made the northern plains the “granary” of the Roman province of Africa. Durum wheat is still the base of couscous and pasta.",
                "جعلت الحبوب من سهول الشمال «مخزن غلال» إفريقيا الرومانية. ولا يزال القمح الصلب أساس الكسكسي والعجائن.") },
    { id: 'orge', emoji: '🌿', color: '#9aa24a', fr: 'Orge', en: 'Barley', ar: 'الشعير',
      regions: ['TN-82', 'TN-83', 'TN-33'], varieties: ['ardhaoui'],
      history: L("L'orge supporte mieux la sécheresse et les sols pauvres que le blé : c'est une céréale essentielle du sud aride et de l'alimentation du bétail.",
                "Barley copes with drought and poor soils better than wheat: it is a key cereal of the arid south and of animal feed.",
                "يتحمل الشعير الجفاف والتربة الفقيرة أفضل من القمح، وهو حبوب أساسية في الجنوب الجاف وفي علف الماشية.") },
    { id: 'piment', emoji: '🌶️', color: '#c0392b', fr: 'Piment', en: 'Chili pepper', ar: 'الفلفل الحار',
      regions: ['TN-21', 'TN-41', 'TN-43'], varieties: [],
      history: L("Le piment est arrivé des Amériques après 1492. Séché puis moulu, il est la base de la harissa ; Nabeul et Kairouan comptent parmi ses zones les plus connues.",
                "Chili peppers came from the Americas after 1492. Dried and ground, they are the base of harissa; Nabeul and Kairouan are among the best-known growing areas.",
                "وصل الفلفل من الأمريكتين بعد 1492. وبعد تجفيفه وطحنه يصبح أساس الهريسة، وتُعدّ نابل والقيروان من أشهر مناطق زراعته.") },
    { id: 'henne', emoji: '🍃', color: '#7a5c2e', fr: 'Henné', en: 'Henna', ar: 'الحناء',
      regions: ['TN-81'], varieties: [],
      history: L("Le henné de l'oasis de Gabès sert depuis longtemps de teinture naturelle et accompagne les traditions de mariage et de fête.",
                "Henna from the Gabès oasis has long been used as a natural dye and is part of wedding and festive traditions.",
                "تُستعمل حناء واحة قابس منذ زمن بعيد كصبغة طبيعية، وهي جزء من تقاليد الأعراس والأفراح.") },
    { id: 'grenadier', emoji: '🍎', color: '#a3263a', fr: 'Grenadier', en: 'Pomegranate', ar: 'الرمان',
      regions: ['TN-71', 'TN-81', 'TN-72'], varieties: [],
      history: L("Les grenadiers prospèrent dans les oasis de Gafsa et de Gabès. Le fruit est, dans tout le bassin méditerranéen, un symbole d'abondance.",
                "Pomegranate trees thrive in the oases of Gafsa and Gabès. Across the Mediterranean the fruit is a symbol of abundance.",
                "ينمو الرمان جيدًا في واحات قفصة وقابس. وهو في حوض المتوسط كله رمز للوفرة.") },
    { id: 'figuier', emoji: '🫐', color: '#6b4a7a', fr: 'Figuier', en: 'Fig', ar: 'التين',
      regions: ['TN-82', 'TN-83', 'TN-23'], varieties: [],
      history: L("Le figuier est un classique des vergers de terres sèches : ses fruits se mangent frais ou se sèchent pour être conservés.",
                "The fig tree is a classic of dry-land orchards: the fruit is eaten fresh or dried to be stored.",
                "التين من أشجار البساتين الجافة المعروفة: يؤكل طازجًا أو يُجفَّف للتخزين.") },
    { id: 'agrumes', emoji: '🍊', color: '#e08a1e', fr: 'Agrumes', en: 'Citrus', ar: 'الحمضيات',
      regions: ['TN-21', 'TN-11', 'TN-12'], varieties: [],
      history: L("Les vergers d'agrumes du Cap Bon et la distillation printanière de la fleur d'oranger font partie de l'identité de la région.",
                "Cap Bon's citrus orchards and the springtime distillation of orange blossom are part of the region's identity.",
                "بساتين الحمضيات في الوطن القبلي وتقطير زهر النارنج في الربيع جزء من هوية الجهة.") },
    { id: 'figuier_barbarie', emoji: '🌵', color: '#4e8f4a', fr: 'Figuier de Barbarie', en: 'Prickly pear', ar: 'التين الشوكي',
      regions: ['TN-41', 'TN-43', 'TN-53'], varieties: [],
      history: L("Originaire du Mexique, le figuier de Barbarie aime les sols secs ; en Tunisie il forme des haies et des plantations, notamment autour de Kairouan.",
                "Native to Mexico, the prickly pear loves dry soils; in Tunisia it forms hedges and groves, notably around Kairouan.",
                "موطنه الأصلي المكسيك، ويحب التربة الجافة؛ وفي تونس يُزرع أسيجةً وبساتين، خاصة حول القيروان.") },
    { id: 'amandier', emoji: '🌰', color: '#a97c50', fr: 'Amandier', en: 'Almond', ar: 'اللوز',
      regions: ['TN-61', 'TN-43', 'TN-42'], varieties: [],
      history: L("L'amandier résiste bien à la sécheresse et forme de grandes plantations pluviales, notamment autour de Sfax et de Sidi Bouzid.",
                "Almond trees resist drought well and form large rain-fed orchards, notably around Sfax and Sidi Bouzid.",
                "يتحمل اللوز الجفاف جيدًا ويشكّل بساتين بعلية واسعة، خاصة حول صفاقس وسيدي بوزيد.") },
    { id: 'pistachier', emoji: '🥜', color: '#8cab5a', fr: 'Pistachier', en: 'Pistachio', ar: 'الفستق',
      regions: ['TN-41', 'TN-43', 'TN-71'], varieties: [],
      history: L("Le pistachier est cultivé dans le centre semi-aride (Kairouan, Sidi Bouzid, Gafsa), où il supporte bien les étés secs.",
                "Pistachio trees are grown in the semi-arid centre (Kairouan, Sidi Bouzid, Gafsa), where they handle dry summers well.",
                "يُزرع الفستق في الوسط شبه الجاف (القيروان وسيدي بوزيد وقفصة) حيث يتحمل صيف الجفاف.") },
    { id: 'vigne', emoji: '🍇', color: '#6d2e5b', fr: 'Vigne', en: 'Vine', ar: 'الكروم',
      regions: ['TN-21', 'TN-13'], varieties: [],
      history: L("La viticulture tunisienne remonte à l'époque carthaginoise ; le Cap Bon et la région de Mornag sont connus pour leurs vignobles.",
                "Tunisian viticulture goes back to Carthaginian times; Cap Bon and the Mornag area are known for their vineyards.",
                "تعود زراعة الكروم في تونس إلى العهد القرطاجي؛ وتشتهر منطقتا الوطن القبلي ومرناق بكرومهما.") },
    { id: 'jasmin', emoji: '🌼', color: '#d9c25a', fr: 'Jasmin', en: 'Jasmine', ar: 'الياسمين',
      regions: ['TN-21', 'TN-12'], varieties: [],
      history: L("Le jasmin est un symbole de l'identité tunisienne : ses fleurs sont assemblées en petits bouquets vendus dans la rue ; Nabeul est réputée pour ses cultures.",
                "Jasmine is a symbol of Tunisian identity: its flowers are tied into small bouquets sold in the street; Nabeul is known for growing it.",
                "الياسمين رمز من رموز الهوية التونسية: تُجمع أزهاره في باقات صغيرة تُباع في الشارع، وتشتهر نابل بزراعته.") },
    { id: 'tomate', emoji: '🍅', color: '#d64541', fr: 'Tomate', en: 'Tomato', ar: 'الطماطم',
      regions: ['TN-23', 'TN-21', 'TN-14'], varieties: [],
      history: L("Les cultures maraîchères comme la tomate se développent dans les plaines côtières irriguées, par exemple autour de Bizerte et du Cap Bon.",
                "Market-garden crops such as tomato grow on irrigated coastal plains, for instance around Bizerte and Cap Bon.",
                "تنمو الزراعات السقوية مثل الطماطم في السهول الساحلية المروية، مثل بنزرت والوطن القبلي.") },
    { id: 'artichaut', emoji: '🥬', color: '#6a8f5c', fr: 'Artichaut', en: 'Artichoke', ar: 'الخرشوف',
      regions: ['TN-23', 'TN-21'], varieties: [],
      history: L("L'artichaut est un légume de printemps cultivé dans les plaines irriguées du nord.",
                "Artichoke is a spring vegetable grown on the irrigated plains of the north.",
                "الخرشوف خضرة ربيعية تُزرع في السهول المروية بالشمال.") },
  ];

  /* ---------------- Varieties at risk ---------------- */
  const varieties = [
    { id: 'kentichi', crop: 'palmier', name: 'Kentichi',
      note: L("Datte des oasis du sud, éclipsée par la monoculture de Deglet Nour : risque d'érosion génétique.",
              "Date of the southern oases, overshadowed by Deglet Nour monoculture: risk of genetic erosion.",
              "تمر من واحات الجنوب، تتراجع أمام زراعة دقلة النور وحدها: خطر تآكل الموروث الجيني.") },
    { id: 'alig', crop: 'palmier', name: 'Alig',
      note: L("Variété locale de datte conservée par peu d'exploitants, face à la domination de Deglet Nour.",
              "Local date variety kept by few growers, facing the dominance of Deglet Nour.",
              "صنف محلي من التمر لا يحتفظ به إلا قلة من الفلاحين أمام هيمنة دقلة النور.") },
    { id: 'horra', crop: 'palmier', name: 'Horra',
      note: L("Datte traditionnelle des oasis, de moins en moins plantée.",
              "Traditional oasis date, planted less and less.",
              "تمر تقليدي من الواحات، تتراجع غراسته شيئًا فشيئًا.") },
    { id: 'gerboui', crop: 'olivier', name: 'Gerboui',
      note: L("Variété d'olivier du sud, supplantée par le Chemlali dans les nouvelles plantations.",
              "Olive cultivar from the south, displaced by Chemlali in new plantations.",
              "صنف زيتون من الجنوب، يتراجع أمام الشملالي في الغراسات الجديدة.") },
    { id: 'oueslati', crop: 'olivier', name: 'Oueslati',
      note: L("Variété d'olivier liée à la région de Kairouan, peu replantée aujourd'hui.",
              "Olive cultivar linked to the Kairouan area, rarely replanted today.",
              "صنف زيتون مرتبط بجهة القيروان، قلّ تجديد غراسته اليوم.") },
    { id: 'mahmoudi', crop: 'ble_dur', name: 'Mahmoudi',
      note: L("Blé dur traditionnel (variété population), remplacé par des variétés améliorées.",
              "Traditional durum wheat landrace, replaced by improved varieties.",
              "قمح صلب تقليدي (صنف محلي)، عوّضته أصناف محسّنة.") },
    { id: 'jenah_khotifa', crop: 'ble_dur', name: 'Jenah Khotifa',
      note: L("Ancien blé dur local, aujourd'hui rare dans les champs.",
              "Old local durum wheat, now rare in the fields.",
              "قمح صلب محلي قديم، أصبح نادرًا في الحقول اليوم.") },
    { id: 'ardhaoui', crop: 'orge', name: 'Ardhaoui',
      note: L("Orge traditionnelle adaptée aux sols pauvres, peu cultivée aujourd'hui.",
              "Traditional barley adapted to poor soils, little grown today.",
              "شعير تقليدي متأقلم مع التربة الفقيرة، قلّت زراعته اليوم.") },
  ];

  /* ---------------- Governorates (ids from tunisia-governorates.geojson) ---------------- */
  // [crops, speciality, tradition, at-risk varieties]
  const G = {};
  const g = (id, cr, spec, trad, vr) => { G[id] = { crops: cr, spec, trad, varieties: vr || [] }; };

  g('TN-11', ['ble_dur', 'agrumes'],
    L("Maraîchage et vergers périurbains autour de la capitale.", "Peri-urban market gardening and orchards around the capital.", "فلاحة سقوية وبساتين على أطراف العاصمة."),
    L("Carthage, sur le territoire de Tunis, est le berceau du traité d'agriculture de Magon.", "Carthage, in Tunis, is the home of Mago's farming treatise.", "قرطاج، في ولاية تونس، مهد مؤلف ماغون في الفلاحة."));
  g('TN-12', ['agrumes', 'jasmin'],
    L("Surnommée « ville des roses », avec vergers et cultures maraîchères.", "Nicknamed the “city of roses”, with orchards and vegetable farms.", "تُلقَّب «مدينة الورود»، وفيها بساتين وزراعات سقوية."),
    L("Jardins et vergers entretenus en lisière de la ville.", "Gardens and orchards kept on the edge of the city.", "حدائق وبساتين تُعتنى بها على حافة المدينة."));
  g('TN-13', ['vigne', 'olivier'],
    L("Région viticole de Mornag.", "The Mornag wine-growing area.", "منطقة مرناق المعروفة بالكروم."),
    L("Vendanges d'automne dans les vignobles de Mornag.", "Autumn grape harvests in the Mornag vineyards.", "جني العنب في الخريف بكروم مرناق."));
  g('TN-14', ['ble_dur', 'tomate'],
    L("Plaine fertile de la Medjerda : céréales et maraîchage.", "Fertile Medjerda plain: cereals and market gardening.", "سهل مجردة الخصب: حبوب وزراعات سقوية."),
    L("Agriculture irriguée le long de l'oued Medjerda.", "Irrigated farming along the Medjerda river.", "فلاحة سقوية على امتداد وادي مجردة."));
  g('TN-21', ['agrumes', 'piment', 'vigne', 'jasmin'],
    L("Vergers d'agrumes, piment pour la harissa, vignes et fleurs du Cap Bon.", "Cap Bon citrus orchards, chili for harissa, vines and flowers.", "بساتين الحمضيات والفلفل للهريسة والكروم والأزهار في الوطن القبلي."),
    L("Au printemps, on distille la fleur d'oranger pour en faire l'eau de fleur d'oranger (zhar).", "In spring, orange blossom is distilled into orange-blossom water (zhar).", "في الربيع يُقطَّر زهر النارنج لصنع ماء الزهر."));
  g('TN-22', ['olivier', 'ble_dur'],
    L("Collines de la Dorsale : oliveraies et céréales.", "Hills of the Dorsal range: olive groves and cereals.", "مرتفعات الظهرية: زياتين وحبوب."),
    L("L'aqueduc romain de Zaghouan alimentait Carthage : un héritage de gestion de l'eau.", "The Roman aqueduct from Zaghouan supplied Carthage: a heritage of water management.", "كان قناة زغوان الرومانية تزوّد قرطاج بالماء: إرث في تدبير المياه."));
  g('TN-23', ['tomate', 'artichaut', 'olivier'],
    L("Maraîchage côtier (tomate, pomme de terre, artichaut) et oliveraies.", "Coastal market gardening (tomato, potato, artichoke) and olive groves.", "فلاحة سقوية ساحلية (طماطم وبطاطا وخرشوف) وزياتين."),
    L("Le parc national d'Ichkeul, zone humide classée à l'UNESCO, lie agriculture et biodiversité.", "Ichkeul National Park, a UNESCO-listed wetland, ties farming to biodiversity.", "حديقة إشكل الوطنية، منطقة رطبة مصنّفة لدى اليونسكو، تربط الفلاحة بالتنوع البيولوجي."));
  g('TN-31', ['ble_dur', 'orge'],
    L("Le « grenier » du pays : grandes cultures céréalières.", "The country's “granary”: large-scale cereal farming.", "«مخزن غلال» البلاد: زراعات حبوب واسعة."),
    L("Une tradition céréalière qui remonte à l'époque romaine.", "A cereal tradition going back to Roman times.", "تقليد زراعة الحبوب يعود إلى العهد الروماني."), ['mahmoudi', 'jenah_khotifa']);
  g('TN-32', ['ble_dur', 'olivier'],
    L("Céréales de la vallée de la Medjerda et forêts de chênes-lièges de la Kroumirie.", "Medjerda-valley cereals and the cork-oak forests of the Kroumirie.", "حبوب وادي مجردة وغابات الفلين بخمير."),
    L("La récolte du liège dans les forêts de Kroumirie.", "Cork harvesting in the Kroumirie forests.", "جني الفلين في غابات خمير."));
  g('TN-33', ['ble_dur', 'orge', 'amandier'],
    L("Hautes plaines de céréales pluviales et arbres fruitiers.", "High plains of rain-fed cereals and tree crops.", "سهول عالية لحبوب بعلية وأشجار مثمرة."),
    L("Agriculture pluviale des hauts plateaux.", "Rain-fed farming of the highlands.", "فلاحة بعلية بالمرتفعات."));
  g('TN-34', ['ble_dur', 'olivier', 'amandier'],
    L("Céréales, oliviers et amandiers sur les hauteurs.", "Cereals, olive and almond trees on the uplands.", "حبوب وزيتون ولوز بالمرتفعات."),
    L("Le site romain de Makthar domine un pays de grandes cultures.", "The Roman site of Makthar overlooks a land of field crops.", "موقع مكثر الروماني يشرف على بلاد الزراعات الكبرى."));
  g('TN-41', ['piment', 'figuier_barbarie', 'pistachier', 'ble_dur', 'olivier'],
    L("Piment, figuiers de Barbarie, pistachiers et céréales sur une plaine semi-aride.", "Chili, prickly pear, pistachio and cereals on a semi-arid plain.", "فلفل وتين شوكي وفستق وحبوب في سهل شبه جاف."),
    L("À l'automne, les piments sèchent au soleil avant d'être transformés en harissa.", "In autumn, chilies dry in the sun before becoming harissa.", "في الخريف يُجفَّف الفلفل تحت الشمس قبل تحويله إلى هريسة."), ['oueslati']);
  g('TN-42', ['ble_dur', 'amandier'],
    L("Hautes terres : alfa, céréales et amandiers.", "Highlands: alfa grass, cereals and almond trees.", "مرتفعات: حلفاء وحبوب ولوز."),
    L("La récolte de l'alfa, fibre des steppes, est une activité traditionnelle.", "Harvesting alfa, a steppe fibre grass, is a traditional activity.", "جني الحلفاء، ليف السهوب، نشاط تقليدي."));
  g('TN-43', ['amandier', 'pistachier', 'piment', 'olivier'],
    L("Grande zone de maraîchage irrigué et d'arboriculture (amandiers, pistachiers).", "Major area of irrigated vegetables and tree crops (almond, pistachio).", "منطقة كبرى للخضر المروية والأشجار المثمرة (لوز وفستق)."),
    L("Puits et irrigation ont transformé la steppe en terres cultivées.", "Wells and irrigation turned steppe into farmland.", "حوّلت الآبار والري السهوب إلى أراضٍ مزروعة."));
  g('TN-51', ['olivier'],
    L("Oliveraies du Sahel.", "Olive groves of the Sahel.", "زياتين الساحل."),
    L("Les meskats, systèmes de collecte des eaux de pluie, nourrissaient les oliviers du Sahel.", "Meskats, rainwater-harvesting systems, fed the Sahel's olive trees.", "كانت «المساكات» نظام جمع مياه الأمطار لسقي زياتين الساحل."));
  g('TN-52', ['olivier'],
    L("Plaine littorale du Sahel : oliveraies et maraîchage.", "Coastal Sahel plain: olive groves and market gardening.", "سهل الساحل: زياتين وزراعات سقوية."),
    L("Oliveraies pluviales entretenues de génération en génération.", "Rain-fed olive groves tended for generations.", "زياتين بعلية تتوارثها الأجيال."));
  g('TN-53', ['olivier', 'figuier_barbarie'],
    L("Oliveraies et communautés de pêcheurs sur le littoral.", "Olive groves and fishing communities on the coast.", "زياتين وتجمعات صيد على الساحل."),
    L("Le littoral allie champs d'oliviers et pêche traditionnelle.", "The coast blends olive fields and traditional fishing.", "يجمع الساحل بين حقول الزيتون والصيد التقليدي."));
  g('TN-61', ['olivier', 'amandier'],
    L("L'une des plus vastes zones d'oliveraies du pays, avec l'olivier Chemlali.", "One of the country's largest olive-growing areas, with the Chemlali olive.", "من أوسع مناطق الزيتون بالبلاد، وأشهر أصنافها الشملالي."),
    L("Le Chemlali, adapté aux plaines arides de Sfax, porte la production d'huile locale.", "Chemlali, adapted to Sfax's arid plains, carries local oil production.", "الشملالي المتأقلم مع سهول صفاقس الجافة هو عماد إنتاج الزيت المحلي."));
  g('TN-71', ['grenadier', 'palmier'],
    L("Oasis de montagne et du désert : grenadiers, palmiers et abricotiers.", "Mountain and desert oases: pomegranate, date palm and apricot trees.", "واحات جبلية وصحراوية: رمان ونخيل ومشمش."),
    L("Les oasis reposent sur le partage de l'eau entre jardiniers.", "Oases depend on water sharing between gardeners.", "تقوم الواحات على اقتسام الماء بين الفلاحين."));
  g('TN-72', ['palmier', 'grenadier'],
    L("Oasis du Jérid : cœur de la production de Deglet Nour.", "Jérid oases: the heartland of Deglet Nour production.", "واحات الجريد: قلب إنتاج دقلة النور."),
    L("Un tour d'eau traditionnel répartit l'irrigation entre les jardins de l'oasis.", "A traditional rotation shares irrigation between oasis gardens.", "يوزّع نظام تناوب تقليدي مياه الري بين جنان الواحة."), ['kentichi', 'alig', 'horra']);
  g('TN-73', ['palmier'],
    L("L'un des principaux gouvernorats producteurs de dattes (Nefzaoua).", "One of the main date-producing governorates (Nefzaoua).", "من أهم ولايات إنتاج التمور (نفزاوة)."),
    L("Le Festival international du Sahara, à Douz, célèbre la vie du désert.", "The International Sahara Festival in Douz celebrates desert life.", "مهرجان الصحراء الدولي بدوز يحتفي بحياة الصحراء."), ['kentichi', 'alig', 'horra']);
  g('TN-81', ['henne', 'grenadier', 'palmier'],
    L("Oasis de Gabès, souvent décrite comme l'unique oasis côtière de Méditerranée : henné, grenadiers, palmiers.", "The Gabès oasis, often described as the Mediterranean's only coastal oasis: henna, pomegranate, date palms.", "واحة قابس، التي توصف غالبًا بأنها الواحة الساحلية الوحيدة بالمتوسط: حناء ورمان ونخيل."),
    L("Culture étagée sous les palmiers et tradition du henné.", "Layered growing beneath the palms and the henna tradition.", "زراعة على طبقات تحت النخيل وتقليد الحناء."));
  g('TN-82', ['olivier', 'figuier', 'orge', 'palmier'],
    L("Oliviers, figuiers et orge sur des sols pauvres ; Djerba et Zarzis.", "Olive, fig and barley on poor soils; Djerba and Zarzis.", "زيتون وتين وشعير في تربة فقيرة؛ جربة وجرجيس."),
    L("Les jessour, terrasses et petits barrages, retiennent l'eau de pluie sur les collines.", "Jessour, terraces and small dams, hold rainwater on the hills.", "تحتجز «الجسور»، مدرجات وسدود صغيرة، مياه الأمطار في المرتفعات."), ['gerboui']);
  g('TN-83', ['olivier', 'orge'],
    L("Grand sud : orge, oliviers et élevage.", "Deep south: barley, olive trees and herding.", "أقصى الجنوب: شعير وزيتون وتربية ماشية."),
    L("Les ksour et leurs ghorfas servaient de greniers pour les céréales, l'huile et les dattes.", "Ksour and their ghorfas served as stores for grain, oil and dates.", "كانت القصور وغرفها مخازن للحبوب والزيت والتمور."));

  /* ---------------- Quotes of the day ---------------- */
  const quotes = [
    L("Les graines que nous gardons aujourd'hui sont les récoltes de demain.", "The seeds we preserve today are the harvests of tomorrow.", "البذور التي نحفظها اليوم هي حصاد الغد."),
    L("Un olivier planté aujourd'hui fera de l'ombre à nos petits-enfants.", "An olive tree planted today will shade our grandchildren.", "شجرة زيتون تُغرس اليوم ستظلّل أحفادنا."),
    L("Chaque goutte d'eau économisée est une récolte gagnée.", "Every drop of water saved is a harvest earned.", "كل قطرة ماء نوفّرها هي محصول نربحه."),
    L("Dans l'oasis, chaque étage de verdure protège celui du dessous.", "In the oasis, every layer of green protects the one below.", "في الواحة، كل طبقة خضراء تحمي التي تحتها."),
    L("Préserver une variété ancienne, c'est garder une page de notre histoire.", "Saving an old variety means keeping a page of our history.", "حفظ صنف قديم هو حفظ لصفحة من تاريخنا."),
    L("La terre se souvient de ceux qui en prennent soin.", "The land remembers those who care for it.", "الأرض تتذكّر من يعتني بها."),
    L("La diversité des semences est l'assurance de nos champs.", "Seed diversity is insurance for our fields.", "تنوّع البذور هو تأمين لحقولنا."),
    L("Partager un plant, c'est partager un avenir.", "Sharing a seedling means sharing a future.", "مشاركة شتلة هي مشاركة للمستقبل."),
    L("Le blé du nord et la datte du sud racontent la même Tunisie.", "The wheat of the north and the dates of the south tell the same Tunisia.", "قمح الشمال وتمر الجنوب يرويان تونس نفسها."),
    L("Semer est un acte d'optimisme.", "Sowing is an act of optimism.", "الزرع فعل تفاؤل."),
    L("Le climat change ; nos savoir-faire peuvent s'adapter.", "The climate is changing; our know-how can adapt.", "المناخ يتغيّر، ومعارفنا قادرة على التأقلم."),
    L("Un sol vivant est un grenier pour l'avenir.", "Living soil is a granary for the future.", "التربة الحيّة مخزن للمستقبل."),
    L("Chaque jardin est une petite banque de biodiversité.", "Every garden is a small bank of biodiversity.", "كل حديقة بنك صغير للتنوع البيولوجي."),
    L("Les anciens cultivaient avec peu d'eau : apprenons de leur patience.", "Our elders farmed with little water: let us learn from their patience.", "كان الأجداد يزرعون بقليل من الماء، فلنتعلّم من صبرهم."),
    L("Planter, c'est dire à demain : je compte sur toi.", "To plant is to tell tomorrow: I count on you.", "أن تغرس يعني أن تقول للغد: أعوّل عليك."),
    L("La fleur d'oranger parfume le printemps, la mémoire parfume les saisons.", "Orange blossom perfumes the spring, memory perfumes the seasons.", "زهر النارنج يعطّر الربيع، والذاكرة تعطّر الفصول."),
    L("Une variété disparue ne revient jamais : protégeons celles qui restent.", "A lost variety never comes back: let us protect those that remain.", "الصنف الذي ينقرض لا يعود، فلنحمِ ما تبقّى."),
    L("Cultiver local, c'est goûter son pays.", "Growing local means tasting your country.", "الزراعة المحلية هي تذوّق للوطن."),
    L("Du nord au désert, l'eau est le premier trésor du paysan.", "From the north to the desert, water is the farmer's first treasure.", "من الشمال إلى الصحراء، الماء أول كنز للفلاح."),
    L("Prendre soin du sol, c'est prendre soin de nos enfants.", "Caring for the soil means caring for our children.", "العناية بالتربة هي عناية بأبنائنا."),
  ];


  /* ---------------- Governorate colours by macro-region (from the dataset's `region` property) ---------------- */
  const zones = {
    'grand-tunis': '#6fa38a', 'nord-est': '#4e9a6a', 'nord-ouest': '#7fb069', 'centre-est': '#b5a642',
    'centre-ouest': '#c98b3a', 'sud-ouest': '#d4a24c', 'sud-est': '#c9733b',
  };

  const govNames = {"TN-11": ["Tunis", "Tunis", "تونس"], "TN-12": ["Ariana", "Ariana", "أريانة"], "TN-13": ["Ben Arous", "Ben Arous", "بن عروس"], "TN-14": ["La Manouba", "Manouba", "منوبة"], "TN-21": ["Nabeul", "Nabeul", "نابل"], "TN-22": ["Zaghouan", "Zaghouan", "زغوان"], "TN-23": ["Bizerte", "Bizerte", "بنزرت"], "TN-31": ["Béja", "Béja", "باجة"], "TN-32": ["Jendouba", "Jendouba", "جندوبة"], "TN-33": ["Le Kef", "Kef", "الكاف"], "TN-34": ["Siliana", "Siliana", "سليانة"], "TN-41": ["Kairouan", "Kairouan", "القيروان"], "TN-42": ["Kasserine", "Kasserine", "القصرين"], "TN-43": ["Sidi Bouzid", "Sidi Bouzid", "سيدي بوزيد"], "TN-51": ["Sousse", "Sousse", "سوسة"], "TN-52": ["Monastir", "Monastir", "المنستير"], "TN-53": ["Mahdia", "Mahdia", "المهدية"], "TN-61": ["Sfax", "Sfax", "صفاقس"], "TN-71": ["Gafsa", "Gafsa", "قفصة"], "TN-72": ["Tozeur", "Tozeur", "توزر"], "TN-73": ["Kébili", "Kebili", "قبلي"], "TN-81": ["Gabès", "Gabès", "قابس"], "TN-82": ["Médenine", "Medenine", "مدنين"], "TN-83": ["Tataouine", "Tataouine", "تطاوين"]};

  window.TAAM_CONTENT = { crops, varieties, gov: G, govNames, quotes, zones };
})();
