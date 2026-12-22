<?php
namespace GU\PptxGenerator;

/**
 * Fills {field_name} placeholders in a .pptx. No REDCap code here, so it can be
 * tested on its own (see tests/).
 */
class PptxFiller
{
    const PATTERN = '/\{([A-Za-z][A-Za-z0-9_]*)\}/';
    const A = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    /** Copy $template to $out and fill every slide and speaker-notes page. */
    public static function fill(string $template, array $values, string $out): void
    {
        if (!copy($template, $out)) throw new \RuntimeException('Could not copy template');
        $zip = new \ZipArchive();
        if ($zip->open($out) !== true) throw new \RuntimeException('Template is not a valid .pptx');
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) $names[] = $zip->getNameIndex($i);
        foreach ($names as $name) {
            if (!preg_match('#^ppt/(slides|notesSlides)/[^/]+\.xml$#', $name)) continue;
            $zip->addFromString($name, self::fillXml($zip->getFromName($name), $values));
        }
        $zip->close();
    }

    /** Replace placeholders in one slide's XML. Unknown placeholders are left as typed. */
    public static function fillXml(string $xml, array $values): string
    {
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        if (!$dom->loadXML($xml, LIBXML_NONET)) throw new \RuntimeException('Bad slide XML');
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('a', self::A);
        $sub = function (string $s) use ($values): string {
            return preg_replace_callback(self::PATTERN, function ($m) use ($values) {
                if (!array_key_exists($m[1], $values)) return $m[0];
                return preg_replace('/\s*\R\s*/', ' ', (string) $values[$m[1]]);   // no line breaks inside one text run
            }, $s);
        };
        foreach ($xp->query('//a:p') as $p) {
            $ts = [];
            foreach ($xp->query('.//a:r/a:t', $p) as $t) $ts[] = $t;
            if (!$ts) continue;
            $full = implode('', array_map(function ($t) { return $t->textContent; }, $ts));
            $total = preg_match_all(self::PATTERN, $full);
            if (!$total) continue;
            $inRuns = 0;
            foreach ($ts as $t) $inRuns += preg_match_all(self::PATTERN, $t->textContent);
            if ($inRuns === $total) {
                // Every placeholder sits inside one run: replace in place, formatting kept.
                foreach ($ts as $t) self::setText($dom, $t, $sub($t->textContent));
            } else {
                // PowerPoint split a placeholder across runs: put the whole line in
                // the first run (its formatting applies to the line) and empty the rest.
                self::setText($dom, $ts[0], $sub($full));
                for ($i = 1; $i < count($ts); $i++) self::setText($dom, $ts[$i], '');
            }
        }
        return $dom->saveXML();
    }

    private static function setText(\DOMDocument $dom, \DOMElement $t, string $s): void
    {
        while ($t->firstChild) $t->removeChild($t->firstChild);
        $t->appendChild($dom->createTextNode($s));    // createTextNode escapes &, <, >
    }
}
