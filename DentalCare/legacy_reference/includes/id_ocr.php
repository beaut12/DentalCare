<?php

// ID reading helpers: image cleanup (GD), OCR (Tesseract), and field parsing.

const TESSERACT_EXE = 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe';
const OCR_SEP = "\n=====PASS=====\n";

const STOP_RE = '~Apelyido|Last\s*Name|Pangalan|Given\s*Name|Gitnang|Middle\s*Name|Petsa|Date\s*of\s*Birth|Birth\s*(?:date|day)|Kapanganakan|Tirahan|Address|ID\s*(?:Number|No)|Expir|Valid\s*Until|SAMPLE\s*-~i';


function gd_ready()
{
    return function_exists('imagecreatefromstring')
        && function_exists('imagefilter');
}


function tess($path, $psm)
{
    $out = [];

    exec(
        '"' . TESSERACT_EXE . '" "' . $path
        . '" stdout -l eng --psm '
        . (int)$psm
        . ' --dpi 300 2>&1',
        $out
    );

    return trim(implode("\n", $out));
}


// Makes cleaned copies of the ID image. Returns [[file, psm], ...]
function make_variants($path, $dir)
{
    $files = [];

    if (!gd_ready()) {
        return $files;
    }

    $im = @imagecreatefromstring(
        file_get_contents($path)
    );

    if (!$im) {
        return $files;
    }

    $w = imagesx($im);
    $h = imagesy($im);

    if ($w < 1600 || $w > 2600) {
        $nw = 2000;
        $nh = (int)round($h * $nw / $w);

        $re = imagecreatetruecolor($nw, $nh);

        imagefill(
            $re,
            0,
            0,
            imagecolorallocate($re, 255, 255, 255)
        );

        imagecopyresampled(
            $re,
            $im,
            0,
            0,
            0,
            0,
            $nw,
            $nh,
            $w,
            $h
        );

        imagedestroy($im);

        $im = $re;
        $w = $nw;
        $h = $nh;
    }

    // Variant 1: gray + strong contrast
    imagefilter($im, IMG_FILTER_GRAYSCALE);
    imagefilter($im, IMG_FILTER_CONTRAST, -35);

    $f1 = $dir . '/g_' . uniqid() . '.png';

    imagepng($im, $f1);

    $files[] = [$f1, 6];
    $files[] = [$f1, 11];


    // Variant 2: black and white
    $bw = imagecreatetruecolor($w, $h);

    imagecopy(
        $bw,
        $im,
        0,
        0,
        0,
        0,
        $w,
        $h
    );

    imagetruecolortopalette($bw, false, 2);

    $f2 = $dir . '/b_' . uniqid() . '.png';

    imagepng($bw, $f2);

    $files[] = [$f2, 6];

    imagedestroy($bw);


    // Variant 3: right side only (skips the photo)
    $crop = imagecrop(
        $im,
        [
            'x' => (int)($w * 0.28),
            'y' => 0,
            'width' => (int)($w * 0.72),
            'height' => $h
        ]
    );

    if ($crop) {
        $f3 = $dir . '/c_' . uniqid() . '.png';

        imagepng($crop, $f3);

        $files[] = [$f3, 6];
        $files[] = [$f3, 11];

        imagedestroy($crop);
    }

    imagedestroy($im);

    return $files;
}


function run_ocr($path)
{
    @set_time_limit(180);

    $dir = __DIR__ . '/../private/tmp';

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $texts = [
        tess($path, 6)
    ];

    $tmp = [];

    foreach (make_variants($path, $dir) as [$file, $psm]) {
        $texts[] = tess($file, $psm);
        $tmp[$file] = true;
    }

    foreach (array_keys($tmp) as $file) {
        @unlink($file);
    }

    return implode(OCR_SEP, $texts);
}


// Returns Y-m-d or null.
// Accepts 1990-01-31, 31/01/1990, JANUARY 31, 1990, 31 JAN 1990
// Tolerates OCR noise such as "JANUARY: 26, 2006" or "JANUARY 26, 17,2006"
function norm_date($s)
{
    static $mon = [
        'JAN' => 1,
        'FEB' => 2,
        'MAR' => 3,
        'APR' => 4,
        'MAY' => 5,
        'JUN' => 6,
        'JUL' => 7,
        'AUG' => 8,
        'SEP' => 9,
        'OCT' => 10,
        'NOV' => 11,
        'DEC' => 12
    ];

    $names = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC';

    $s = strtoupper(
        preg_replace('/\s+/', ' ', (string)$s)
    );

    $y = $mth = $d = null;

    if (
        preg_match(
            '~\b(\d{4})\s*[-/.]\s*(\d{1,2})\s*[-/.]\s*(\d{1,2})\b~',
            $s,
            $m
        )
    ) {
        [$y, $mth, $d] = [$m[1], $m[2], $m[3]];

    } elseif (
        preg_match(
            '~\b(' . $names . ')[A-Z]*[^A-Z0-9]*(\d{1,2})\D{0,4}(?:\d{1,2}\D{1,3})?(\d{4})\b~',
            $s,
            $m
        )
    ) {
        [$y, $mth, $d] = [$m[3], $mon[$m[1]], $m[2]];

    } elseif (
        preg_match(
            '~\b(\d{1,2})\s*(' . $names . ')[A-Z]*[^A-Z0-9]*(\d{4})\b~',
            $s,
            $m
        )
    ) {
        [$y, $mth, $d] = [$m[3], $mon[$m[2]], $m[1]];

    } elseif (
        preg_match(
            '~\b(\d{1,2})\s*[-/.]\s*(\d{1,2})\s*[-/.]\s*(\d{4})\b~',
            $s,
            $m
        )
    ) {
        if (
            checkdate(
                (int)$m[2],
                (int)$m[1],
                (int)$m[3]
            )
        ) {
            [$y, $mth, $d] = [$m[3], $m[2], $m[1]];

        } else {
            [$y, $mth, $d] = [$m[3], $m[1], $m[2]];
        }
    }

    if (
        $y
        && checkdate(
            (int)$mth,
            (int)$d,
            (int)$y
        )
    ) {
        return sprintf(
            '%04d-%02d-%02d',
            $y,
            $mth,
            $d
        );
    }

    return null;
}


function clean_name($v, $needUpper = false)
{
    $v = preg_replace(
        '~[^\p{L}\'\-\., ]~u',
        ' ',
        (string)$v
    );

    $v = trim(
        preg_replace('~\s+~', ' ', $v),
        " .,-'"
    );

    if (
        $v === ''
        || preg_match(
            '~Name|Apelyido|Pangalan|Date|Birth|Address~i',
            $v
        )
    ) {
        return null;
    }

    $letters = preg_replace(
        '~[^\p{L}]~u',
        '',
        $v
    );

    if (mb_strlen($letters) < 2) {
        return null;
    }

    $tokens = explode(' ', $v);
    $good = 0;

    foreach ($tokens as $t) {
        if (mb_strlen($t) >= 2) {
            $good++;
        }
    }

    if ($good * 2 < count($tokens)) {
        return null;
    }

    if (
        $needUpper
        && preg_match_all('~\p{Lu}~u', $v) / mb_strlen($letters) < 0.8
    ) {
        return null;
    }

    if (
        $needUpper
        && preg_match('~\p{Ll}~u', $v)
    ) {
        return null;   // may lowercase = basura
    }

    if ($needUpper) {
        $hasLong = false;

        foreach ($tokens as $t) {
            if (mb_strlen($t) >= 3) {
                $hasLong = true;
            }
        }

        if (!$hasLong) {
            return null; // puro maiikling piraso = basura
        }
    }

    return $v;
}


// Finds a label line, then returns the first valid value on the same line or the next 2 lines.
function label_value($lines, $labelRe, $ok, $skipRe = null)
{
    $n = count($lines);

    for ($i = 0; $i < $n; $i++) {
        if (
            $skipRe
            && preg_match($skipRe, $lines[$i])
        ) {
            continue;
        }

        if (
            !preg_match(
                $labelRe,
                $lines[$i],
                $m,
                PREG_OFFSET_CAPTURE
            )
        ) {
            continue;
        }

        $cands = [
            substr(
                $lines[$i],
                $m[0][1] + strlen($m[0][0])
            )
        ];

        for (
            $j = $i + 1;
            $j <= $i + 2 && $j < $n;
            $j++
        ) {
            $cands[] = $lines[$j];
        }

        foreach ($cands as $k => $c) {
            $c = trim($c, " \t:/-|");

            if ($c === '') {
                continue;
            }

            if (
                $k > 0
                && preg_match(STOP_RE, $c)
            ) {
                break;
            }

            $v = $ok($c);

            if ($v !== null) {
                return $v;
            }
        }
    }

    return null;
}


function address_value($lines)
{
    $n = count($lines);

    for ($i = 0; $i < $n; $i++) {
        if (
            !preg_match(
                '~(?:Tirahan\s*/?\s*)?Address\s*:?|Tirahan~i',
                $lines[$i],
                $m,
                PREG_OFFSET_CAPTURE
            )
        ) {
            continue;
        }

        $parts = [
            substr(
                $lines[$i],
                $m[0][1] + strlen($m[0][0])
            )
        ];

        for (
            $j = $i + 1;
            $j <= $i + 3 && $j < $n;
            $j++
        ) {
            if (preg_match(STOP_RE, $lines[$j])) {
                break;
            }

            $parts[] = $lines[$j];
        }

        $a = preg_replace(
            '~PASTE YOUR|PHOTO HERE~i',
            ' ',
            implode(' ', $parts)
        );

        $a = preg_replace(
            '~[^A-Za-z0-9, ]~',
            ' ',
            $a
        );

        // Kung mostly uppercase ang address, tanggalin ang mga salitang may lowercase (dumi ng OCR)
        if (
            preg_match_all('~[A-Z]~', $a)
            > preg_match_all('~[a-z]~', $a)
        ) {
            $a = preg_replace(
                '~\b\w*[a-z]\w*\b~',
                ' ',
                $a
            );
        }

        $a = trim(
            preg_replace('~\s+~', ' ', $a),
            " ,"
        );

        if (
            strlen($a) >= 8
            && preg_match('~[A-Za-z]{3}~', $a)
        ) {
            return $a;
        }
    }

    return null;
}


// Works out what kind of card the picture really is, from the text printed on it.
// Returns a list such as ['PhilSys'] or ['School ID']; empty if it can't tell.
function detect_id_types($raw)
{
    $t = (string)$raw;
    $found = [];

    // The sample test card prints these words on itself
    if (
        preg_match(
            '~SAMPLE\s+ID|FOR\s+TESTING\s+ONLY|NOT\s+A\s+REAL\s+ID~i',
            $t
        )
    ) {
        $found[] = 'Sample ID';
    }

    // PhilSys: strong clues count 2, weaker clues count 1, need 3 or more
    $score = 0;

    if (
        preg_match(
            '~PAGKAKAKILAN|PHILIPPINE\s+IDENT|PHILSYS~i',
            $t
        )
    ) {
        $score += 2;
    }

    if (
        preg_match(
            '~Apelyido|Gitnang|Kapanganakan|Digital\s+Nation|Pambansang\s+ID~i',
            $t
        )
    ) {
        $score += 1;
    }

    if (
        preg_match(
            '~REPUBLIKA\s+NG\s+PILIPINAS|Republic\s+of\s+the\s+Philippines~i',
            $t
        )
    ) {
        $score += 1;
    }

    if (
        preg_match(
            '~\b\d{4}[- .]?\d{4}[- .]?\d{4}[- .]?\d{4}\b~',
            $t
        )
    ) {
        $score += 1;
    }

    $isPhilSys = $score >= 3
        && !in_array('Sample ID', $found, true);

    if ($isPhilSys) {
        $found[] = 'PhilSys';
    }

    // School ID: needs a school word AND at least one student-type clue
    $school = preg_match(
        '~(UNIVERSITY|UNIVERSIDAD|COLLEGE|KOLEHIYO|SCHOOL|ACADEMY|INSTITUTE|POLYTECHNIC|PAMANTASAN|PAARALAN|LYCEUM|SEMINARY|TECHNICAL|HIGH\s*SCHOOL|BATSTATE|BATANGAS\s*STATE|\.EDU\b)~i',
        $t
    );

    $student = preg_match(
        '~(STUDENT|ESTUDYANTE|LEARNER|LRN|COURSE|PROGRAM|YEAR\s*LEVEL|GRADE|SECTION|STRAND|BACHELOR|ENROLL|S\.?Y\.?\s*20\d\d|20\d\d\s*[-\x{2013}]\s*20\d\d|ID\s*(?:NO|NUMBER)|ID\s*#|\b\d{2}-\d{4,6}\b)~iu',
        $t
    );

    if (
        $school
        && $student
        && !$isPhilSys
        && !in_array('Sample ID', $found, true)
    ) {
        $found[] = 'School ID';
    }

    return $found;
}


// School IDs usually have no "Name:" label; the name is the big all-caps line.
function school_name_guess($lines)
{
    $skip = '~UNIVERSITY|COLLEGE|SCHOOL|ACADEMY|INSTITUTE|STUDENT|REPUBLIC|PILIPINAS|PHILIPPINES|CITY|PROVINCE|VALID|COURSE|PROGRAM|DEPARTMENT|ID\b|NO\b|SIGNATURE|DEAN|REGISTRAR|PRESIDENT~i';

    foreach ($lines as $ln) {
        $ln = trim(
            preg_replace(
                '~[^A-Za-z\'\-\., ]~',
                ' ',
                $ln
            )
        );

        $ln = trim(
            preg_replace('~\s+~', ' ', $ln)
        );

        if (
            $ln === ''
            || preg_match($skip, $ln)
        ) {
            continue;
        }

        if (preg_match('~[a-z]~', $ln)) {
            continue; // all caps only
        }

        $tokens = explode(' ', $ln);

        if (
            count($tokens) < 2
            || count($tokens) > 5
        ) {
            continue;
        }

        $v = clean_name($ln, true);

        if ($v !== null) {
            return $v;
        }
    }

    return null;
}


function parse_one($t, $type)
{
    $lines = array_values(
        array_filter(
            array_map(
                'trim',
                explode(
                    "\n",
                    str_replace("\r", '', $t)
                )
            ),
            'strlen'
        )
    );

    $r = [
        'last' => null,
        'given' => null,
        'middle' => null,
        'name' => null,
        'birthdate' => null,
        'address' => null,
        'id_number' => null,
        'expiry' => null
    ];

    $up = fn($v) => clean_name($v, true);
    $any = fn($v) => clean_name($v, false);
    $dt = fn($v) => norm_date($v);

    $dob = function ($v) {
        $d = norm_date($v);

        return (
            $d
            && $d >= '1900-01-01'
            && $d < date('Y-m-d')
        )
            ? $d
            : null;
    };


    // PhilSys style (Filipino / English labels)
    $r['last'] = label_value(
        $lines,
        '~Apelyido\s*/?\s*(?:Last\s*Names?)?|Last\s*Names?~i',
        $up,
        '~Gitnang|Middle~i'
    );

    $r['given'] = label_value(
        $lines,
        '~Mga\s*Pangalan\s*/?\s*(?:Given\s*Names?)?|Given\s*Names?~i',
        $up
    );

    $r['middle'] = label_value(
        $lines,
        '~Gitnang\s*Apelyido\s*/?\s*(?:Middle\s*Names?)?|Middle\s*Names?~i',
        $up
    );


    // Plain "Name:" label (sample ID and others)
    $r['name'] = label_value(
        $lines,
        '~^\s*(?:Full\s*)?Name\s*:?~i',
        $any,
        '~Last|Given|Middle~i'
    );

    if (
        !$r['name']
        && $type === 'School ID'
    ) {
        $r['name'] = school_name_guess($lines);
    }


    $r['birthdate'] = label_value(
        $lines,
        '~Petsa\s*ng\s*Kapanganakan\s*/?\s*(?:Date\s*of\s*Birth)?|Date\s*of\s*Birth|Birth\s*(?:date|day)|DOB~i',
        $dob
    );

    if (
        !$r['birthdate']
        && $type === 'PhilSys'
    ) {
        foreach ($lines as $ln) {
            if (
                !preg_match(
                    '~\b(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC)[A-Z]*~i',
                    $ln
                )
            ) {
                continue;
            }

            $d = $dob($ln);

            if ($d) {
                $r['birthdate'] = $d;
                break;
            }
        }
    }


    $r['expiry'] = label_value(
        $lines,
        '~Expir\w*|Valid\s*Until~i',
        $dt
    );

    $r['address'] = address_value($lines);


    // ID number
    $pat = [
        'philsys' => '~\b(\d{4})[- .]?(\d{4})[- .]?(\d{4})[- .]?(\d{4})\b~'
    ];

    if (
        $type === 'PhilSys'
        || $type === 'Sample ID'
    ) {
        if (
            preg_match(
                $pat['philsys'],
                $t,
                $m
            )
        ) {
            array_shift($m);

            $r['id_number'] = implode('-', $m);
        }
    }

    if (
        !$r['id_number']
        && $type === 'School ID'
        && preg_match(
            '~(?:Student\s*(?:No|Number|ID)|ID\s*(?:No|Number)|LRN)\.?\s*[:#]?\s*([A-Z0-9][A-Z0-9\-]{4,})~i',
            $t,
            $m
        )
    ) {
        $r['id_number'] = strtoupper($m[1]);
    }

    if (
        !$r['id_number']
        && $type === 'School ID'
        && preg_match(
            '~\b(\d{2}-\d{4,6})\b~',
            $t,
            $m
        )
    ) {
        $r['id_number'] = $m[1];
    }

    if (
        !$r['id_number']
        && preg_match(
            '~ID\s*(?:Number|No\.?)\s*:?\s*([A-Z0-9\-]{6,})~i',
            $t,
            $m
        )
    ) {
        $r['id_number'] = $m[1];
    }

    return $r;
}


// Reads every OCR pass and keeps the answer that appears most often.
function parse_id($raw, $type = '')
{
    $votes = [];

    foreach (explode(OCR_SEP, (string)$raw) as $pass) {
        foreach (parse_one($pass, $type) as $k => $v) {
            if ($v !== null && $v !== '') {
                $votes[$k][$v] = ($votes[$k][$v] ?? 0) + 1;
            }
        }
    }

    $pick = function ($k) use ($votes) {
        if (empty($votes[$k])) {
            return null;
        }

        arsort($votes[$k]);

        return array_key_first($votes[$k]);
    };

    $last = $pick('last');
    $given = $pick('given');
    $mid = $pick('middle');

    $name = trim(
        preg_replace(
            '~\s+~',
            ' ',
            $given . ' ' . $mid . ' ' . $last
        )
    );

    if ($name === '') {
        $name = $pick('name');
    }

    $bd = $pick('birthdate');

    $age = $bd
        ? (new DateTime($bd))->diff(new DateTime())->y
        : null;

    return [
        'name' => $name,
        'birthdate' => $bd,
        'age' => $age,
        'address' => $pick('address'),
        'id_number' => $pick('id_number'),
        'expiry' => $pick('expiry')
    ];
}