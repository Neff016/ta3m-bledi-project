<?php
// Simulated AI service. Later, replace generate() with a call to a real AI API:
// the controller and the views will not need to change.
class ExplicationIA
{
    private static function n(float $v, int $d = 1): string
    {
        return number_format($v, $d, ',', ' ');
    }

    private static function sign(float $v): string
    {
        return $v >= 0 ? '+' : '−';
    }

    public static function generate(Ville $v, Projection $base, Projection $cible, string $lang = 'fr'): string
    {
        if ($lang === 'en' || $lang === 'ar') {
            return self::generateTranslated($v, $base, $cible, $lang);
        }

        if ($cible->annee === $base->annee) {
            return "À {$v->nom}, la situation actuelle ({$base->annee}) est de "
                . self::n($base->temperatureMoy) . " °C en moyenne et "
                . self::n($base->pluviometrie, 0) . " mm de pluie par an, avec un stress hydrique « {$base->stressHydrique} ».\n\n"
                . "Choisissez un horizon plus lointain pour voir comment cela évolue.";
        }

        $dT = $cible->temperatureMoy - $base->temperatureMoy;
        $dR = $base->pluviometrie > 0
            ? ($cible->pluviometrie - $base->pluviometrie) / $base->pluviometrie * 100
            : 0;

        $p1 = "À {$v->nom}, la température moyenne passerait de " . self::n($base->temperatureMoy)
            . " °C ({$base->annee}) à " . self::n($cible->temperatureMoy) . " °C en {$cible->annee}, soit "
            . self::sign($dT) . self::n(abs($dT)) . " °C. Les précipitations évolueraient de "
            . self::n($base->pluviometrie, 0) . " mm à " . self::n($cible->pluviometrie, 0) . " mm ("
            . self::sign($dR) . self::n(abs($dR), 0) . " %).";

        $p2 = match ($cible->stressHydrique) {
            'Critique' => "Le stress hydrique serait critique : l'eau deviendrait le premier facteur limitant pour l'agriculture locale.",
            'Élevé'    => "Le stress hydrique serait élevé : les périodes sèches pèseraient fortement sur les rendements.",
            'Modéré'   => "Le stress hydrique resterait modéré, mais demanderait une gestion plus attentive de l'eau.",
            default    => "Le stress hydrique resterait faible : la région garderait une bonne marge de sécurité.",
        };

        $cultures = $cible->cultures();
        if ($cultures) {
            $conseil = in_array($cible->stressHydrique, ['Critique', 'Élevé'], true)
                ? "Pistes : irrigation goutte à goutte, paillage, variétés locales tolérantes à la sécheresse et calendrier de semis adapté."
                : "Pistes : surveiller la ressource en eau et diversifier les variétés locales.";
            $p3 = "Cultures les plus exposées : " . implode(', ', $cultures) . ". " . $conseil;
        } else {
            $p3 = "Aucune culture n'est signalée comme menacée à cet horizon.";
        }

        $p4 = "Ces valeurs sont des projections illustratives, à confirmer avec des données climatiques officielles.";

        return implode("\n\n", [$p1, $p2, $p3, $p4]);
    }

    // ---------- English / Arabic versions (same structure as the French text) ----------

    private const REGIONS_AR = [
        'Tunis' => 'تونس', 'Ariana' => 'أريانة', 'Ben Arous' => 'بن عروس', 'La Manouba' => 'منوبة', 'Manouba' => 'منوبة',
        'Nabeul' => 'نابل', 'Zaghouan' => 'زغوان', 'Bizerte' => 'بنزرت', 'Béja' => 'باجة', 'Jendouba' => 'جندوبة',
        'Le Kef' => 'الكاف', 'Kef' => 'الكاف', 'Siliana' => 'سليانة', 'Kairouan' => 'القيروان', 'Kasserine' => 'القصرين',
        'Sidi Bouzid' => 'سيدي بوزيد', 'Sousse' => 'سوسة', 'Monastir' => 'المنستير', 'Mahdia' => 'المهدية', 'Sfax' => 'صفاقس',
        'Gafsa' => 'قفصة', 'Tozeur' => 'توزر', 'Kébili' => 'قبلي', 'Gabès' => 'قابس', 'Médenine' => 'مدنين', 'Tataouine' => 'تطاوين',
    ];

    private const CROPS = [
        'blé dur' => ['Durum wheat', 'القمح الصلب'], 'blé tendre' => ['Bread wheat', 'القمح اللين'],
        'orge' => ['Barley', 'الشعير'], 'agrumes' => ['Citrus', 'الحمضيات'], 'olivier' => ['Olive', 'الزيتون'],
        'amandier' => ['Almond', 'اللوز'], 'pistachier' => ['Pistachio', 'الفستق'], 'piment' => ['Chili pepper', 'الفلفل'],
        'pois chiche' => ['Chickpea', 'الحمص'], 'grenadier' => ['Pomegranate', 'الرمان'], 'abricotier' => ['Apricot', 'المشمش'],
        'palmier dattier' => ['Date palm', 'نخيل التمر'], 'figuier' => ['Fig', 'التين'], 'tomate' => ['Tomato', 'الطماطم'],
        'pomme de terre' => ['Potato', 'البطاطا'], 'artichaut' => ['Artichoke', 'الخرشوف'], 'henné' => ['Henna', 'الحناء'],
    ];

    private const STRESS = [
        'Faible'   => ['Low', 'ضعيف'],
        'Modéré'   => ['Moderate', 'متوسط'],
        'Élevé'    => ['High', 'مرتفع'],
        'Critique' => ['Critical', 'حرج'],
    ];

    private static function cropName(string $fr, int $i): string
    {
        return self::CROPS[mb_strtolower($fr)][$i] ?? $fr;
    }

    private static function generateTranslated(Ville $v, Projection $base, Projection $cible, string $lang): string
    {
        $ar   = $lang === 'ar';
        $i    = $ar ? 1 : 0;
        $name = $ar ? (self::REGIONS_AR[$v->nom] ?? $v->nom) : $v->nom;
        $num  = function (float $x, int $d = 1) use ($ar): string {
            return $ar ? number_format($x, $d, '.', '') : number_format($x, $d, '.', ',');
        };
        $stressBase  = self::STRESS[$base->stressHydrique][$i]  ?? $base->stressHydrique;
        $stressCible = self::STRESS[$cible->stressHydrique][$i] ?? $cible->stressHydrique;

        if ($cible->annee === $base->annee) {
            return $ar
                ? "في {$name}، الوضع الحالي ({$base->annee}) هو {$num($base->temperatureMoy)} °م في المتوسط و{$num($base->pluviometrie, 0)} مم من الأمطار سنويًا، مع إجهاد مائي «{$stressBase}».\n\nاختر أفقًا أبعد لترى كيف يتطور ذلك."
                : "In {$name}, the current situation ({$base->annee}) is {$num($base->temperatureMoy)} °C on average and {$num($base->pluviometrie, 0)} mm of rain per year, with \"{$stressBase}\" water stress.\n\nPick a later horizon to see how this evolves.";
        }

        $dT = $cible->temperatureMoy - $base->temperatureMoy;
        $dR = $base->pluviometrie > 0 ? ($cible->pluviometrie - $base->pluviometrie) / $base->pluviometrie * 100 : 0;
        $sT = self::sign($dT) . $num(abs($dT));
        $sR = self::sign($dR) . $num(abs($dR), 0);

        $p1 = $ar
            ? "في {$name}، قد ترتفع درجة الحرارة المتوسطة من {$num($base->temperatureMoy)} °م ({$base->annee}) إلى {$num($cible->temperatureMoy)} °م في {$cible->annee}، أي {$sT} °م. وستتغير الأمطار من {$num($base->pluviometrie, 0)} مم إلى {$num($cible->pluviometrie, 0)} مم ({$sR} %)."
            : "In {$name}, the average temperature would go from {$num($base->temperatureMoy)} °C ({$base->annee}) to {$num($cible->temperatureMoy)} °C in {$cible->annee}, i.e. {$sT} °C. Rainfall would change from {$num($base->pluviometrie, 0)} mm to {$num($cible->pluviometrie, 0)} mm ({$sR} %).";

        $p2 = match ($cible->stressHydrique) {
            'Critique' => $ar ? "سيكون الإجهاد المائي حرجًا: يصبح الماء العامل المحدّد الأول للفلاحة المحلية."
                              : "Water stress would be critical: water would become the first limiting factor for local agriculture.",
            'Élevé'    => $ar ? "سيكون الإجهاد المائي مرتفعًا: ستؤثر فترات الجفاف بشدة على المردودية."
                              : "Water stress would be high: dry spells would weigh heavily on yields.",
            'Modéré'   => $ar ? "سيظل الإجهاد المائي متوسطًا، لكنه يتطلب تصرفًا أدق في الماء."
                              : "Water stress would stay moderate, but would call for more careful water management.",
            default    => $ar ? "سيظل الإجهاد المائي ضعيفًا: تحتفظ الجهة بهامش أمان جيد."
                              : "Water stress would stay low: the region would keep a comfortable safety margin.",
        };

        $cultures = $cible->cultures();
        if ($cultures) {
            $list = implode($ar ? '، ' : ', ', array_map(fn($c) => self::cropName($c, $i), $cultures));
            $hard = in_array($cible->stressHydrique, ['Critique', 'Élevé'], true);
            $tip  = $ar
                ? ($hard ? "الحلول: الري بالتقطير، التغطية العضوية للتربة، أصناف محلية مقاومة للجفاف وروزنامة زراعة ملائمة."
                         : "الحلول: مراقبة الموارد المائية وتنويع الأصناف المحلية.")
                : ($hard ? "Options: drip irrigation, mulching, drought-tolerant local varieties and an adapted sowing calendar."
                         : "Options: monitor water resources and diversify local varieties.");
            $p3 = ($ar ? "المحاصيل الأكثر عرضة للخطر: " : "Most exposed crops: ") . $list . ($ar ? ". " : ". ") . $tip;
        } else {
            $p3 = $ar ? "لا توجد محاصيل مهددة في هذا الأفق." : "No crop is flagged as threatened at this horizon.";
        }

        $p4 = $ar ? "هذه القيم توقعات توضيحية، ينبغي التأكد منها ببيانات مناخية رسمية."
                  : "These values are illustrative projections, to be confirmed with official climate data.";

        return implode("\n\n", [$p1, $p2, $p3, $p4]);
    }
}
