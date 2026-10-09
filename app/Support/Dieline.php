<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductSize;

/** Indicative flat-layout SVG (fold lines + safe area) so customers can start their artwork. */
class Dieline
{
    public static function svg(Product $p, ProductSize $s): string
    {
        $l = $s->length;
        $w = $s->width;
        $h = $s->height ?? 0;
        $bleed = 3;
        $pad = 40;

        [$boxW, $boxH, $shapes, $labels] = match ($p->illustration) {
            'mailer', 'pizza' => self::mailer($l, $w, $h),
            'bag', 'card', 'sticker' => self::flat($l, $w),
            'paper' => self::bag($l, $w, $h),
            default => self::flat($l, $w),
        };

        $vw = $boxW + $pad * 2;
        $vh = $boxH + $pad * 2 + 30;
        $title = e($p->name.' — '.$s->label.' ('.$p->dimensionLabel($s).')');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$vw.' '.$vh.'" width="'.$vw.'mm" height="'.$vh.'mm" font-family="Arial, sans-serif">';
        $svg .= '<rect width="100%" height="100%" fill="#fff"/>';
        $svg .= '<text x="'.$pad.'" y="22" font-size="10" fill="#1B1713" font-weight="bold">KHULO dieline template — '.$title.'</text>';
        $svg .= '<g transform="translate('.$pad.','.($pad + 10).')">'.$shapes.'</g>';
        $svg .= '<g transform="translate('.$pad.','.($pad + 10).')" font-size="7" fill="#C4411A">'.$labels.'</g>';
        $svg .= '<text x="'.$pad.'" y="'.($vh - 14).'" font-size="6" fill="#4A4036">Solid line = cut · Dashed line = fold · Keep text and logos inside the dotted safe area (5 mm from fold/cut) · Extend backgrounds '.$bleed.' mm past the cut line. Indicative layout — we confirm the final dieline in your proof.</text>';

        return $svg.'</svg>';
    }

    private static function rect(float $x, float $y, float $w, float $h, bool $cut = true): string
    {
        $stroke = $cut ? 'stroke="#1B1713" stroke-width="0.6"' : 'stroke="#2563eb" stroke-width="0.4" stroke-dasharray="3 2"';
        $safe = $w > 20 && $h > 20 ? '<rect x="'.($x + 5).'" y="'.($y + 5).'" width="'.($w - 10).'" height="'.($h - 10).'" fill="none" stroke="#C4411A" stroke-width="0.3" stroke-dasharray="1 1.5"/>' : '';

        return '<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" fill="#FAF6F0" '.$stroke.'/>'.$safe;
    }

    private static function mailer(int $l, int $w, int $h): array
    {
        $lid = $w;
        $tuck = min(25, $h);
        $totalW = $h + $l + $h;
        $totalH = $lid + $tuck + $w + $h + $w;
        $s = self::rect($h, $lid + $tuck, $l, $w, false)                       // bottom
            .self::rect($h, $lid + $tuck + $w, $l, $h, false)                 // front
            .self::rect($h, $lid + $tuck - $h, $l, $h, false)                 // back
            .self::rect(0, $lid + $tuck, $h, $w, false)                       // left
            .self::rect($h + $l, $lid + $tuck, $h, $w, false)                 // right
            .self::rect($h, $tuck, $l, $lid, true)                            // lid
            .self::rect($h, $lid + $tuck + $w + $h, $l, $tuck, true);         // tuck flap
        $labels = '<text x="'.($h + $l / 2).'" y="'.($tuck + $lid / 2).'" text-anchor="middle">LID '.$l.'×'.$w.'</text>'
            .'<text x="'.($h + $l / 2).'" y="'.($lid + $tuck + $w / 2).'" text-anchor="middle">BASE '.$l.'×'.$w.'</text>'
            .'<text x="'.($h + $l / 2).'" y="'.($lid + $tuck + $w + $h / 2).'" text-anchor="middle">FRONT '.$l.'×'.$h.'</text>';

        return [$totalW, $totalH + $tuck, $s, $labels];
    }

    private static function flat(int $l, int $w): array
    {
        $isRoll = $w >= 10000;
        if ($isRoll) {
            $w = 60;
        }
        $labels = '<text x="'.($l / 2).'" y="'.($w / 2).'" text-anchor="middle">'.$l.'×'.$w.' mm</text>';

        return [$l, $w, self::rect(0, 0, $l, $w, true), $labels];
    }

    private static function bag(int $l, int $w, int $h): array
    {
        $totalW = $w + $l + $w + $l;
        $s = self::rect(0, 0, $l, $h, false).self::rect($l, 0, $w, $h, false).self::rect($l + $w, 0, $l, $h, false).self::rect($l * 2 + $w, 0, $w, $h, false);
        $labels = '<text x="'.($l / 2).'" y="'.($h / 2).'" text-anchor="middle">FRONT '.$l.'×'.$h.'</text>'
            .'<text x="'.($l + $w + $l / 2).'" y="'.($h / 2).'" text-anchor="middle">BACK '.$l.'×'.$h.'</text>';

        return [$totalW, $h, $s, $labels];
    }
}
