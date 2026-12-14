<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Model;

/**
 * Picks black or white text for a cell background, whichever has the higher WCAG contrast ratio.
 */
class ContrastColor
{
    public const DARK = '#000000';
    public const LIGHT = '#ffffff';

    /**
     * Returns the text color for a CSS background color.
     *
     * Hex (#rgb, #rrggbb) and rgb()/rgba() values are supported. Any other value keeps the dark text.
     *
     * @param string|null $background
     * @return string
     */
    public function forBackground(?string $background): string
    {
        $rgb = $this->parse((string)$background);
        if ($rgb === null) {
            return self::DARK;
        }

        $luminance = 0.2126 * $this->channel($rgb[0])
            + 0.7152 * $this->channel($rgb[1])
            + 0.0722 * $this->channel($rgb[2]);

        $contrastWithDark = ($luminance + 0.05) / 0.05;
        $contrastWithLight = 1.05 / ($luminance + 0.05);

        return $contrastWithLight > $contrastWithDark ? self::LIGHT : self::DARK;
    }

    /**
     * Parses a CSS color into red, green and blue values from 0 to 255.
     *
     * @param string $color
     * @return int[]|null
     */
    private function parse(string $color): ?array
    {
        $color = strtolower(trim($color));

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color, $matches)) {
            $hex = $matches[1];
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            return array_map('hexdec', str_split($hex, 2));
        }

        $number = '\s*(\d{1,3}(?:\.\d+)?)\s*';
        $pattern = '/^rgba?\(' . $number . '[,\s]' . $number . '[,\s]' . $number . '(?:[,\/].*)?\)$/';
        if (preg_match($pattern, $color, $matches)) {
            return [
                (int)min(255, round((float)$matches[1])),
                (int)min(255, round((float)$matches[2])),
                (int)min(255, round((float)$matches[3])),
            ];
        }

        return null;
    }

    /**
     * Converts an sRGB channel to its linear value.
     *
     * @param int $value
     * @return float
     */
    private function channel(int $value): float
    {
        $value /= 255;

        return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }
}
