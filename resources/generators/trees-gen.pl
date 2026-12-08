use strict; use warnings; use utf8;
# Usage : perl resources/generators/trees-gen.pl www/assets/images/forest.svg
# Graines fixes : même dessin à chaque exécution. Les viewBox affichés en sortie servent aux arbres de hero.html.twig.
use open qw(:std :encoding(UTF-8));
# Arbres morts « réalistes » : tronc haut et tordu, branches le long du tronc, couronne qui monte, chicots cassés.
my $PI = 3.14159265;
my $seed;
sub rnd { $seed = ($seed * 1103515245 + 12345) % 2147483648; return $seed / 2147483648; }
sub f { return sprintf('%d', $_[0] >= 0 ? $_[0] + 0.5 : $_[0] - 0.5); }
my (%buckets, @box);
sub grow { my ($x, $y, $w) = @_; $box[0] = $x - $w if $x - $w < $box[0]; $box[2] = $x + $w if $x + $w > $box[2]; $box[1] = $y - $w if $y - $w < $box[1]; $box[3] = $y + $w if $y + $w > $box[3]; }
sub seg {
    my ($x, $y, $a, $len, $w, $bendAmount) = @_;
    my $ex = $x + cos($a) * $len; my $ey = $y - sin($a) * $len;
    my $bend = (rnd() - 0.5) * $len * $bendAmount;
    my $cx = ($x + $ex) / 2 + cos($a + $PI / 2) * $bend; my $cy = ($y + $ey) / 2 - sin($a + $PI / 2) * $bend;
    my $bw = $w < 1.5 ? 1 : int($w + 0.5);
    $buckets{$bw} .= 'M' . f($x) . ' ' . f($y) . 'Q' . f($cx) . ' ' . f($cy) . ' ' . f($ex) . ' ' . f($ey);
    grow($x, $y, $w); grow($ex, $ey, $w); grow($cx, $cy, 0);
    return ($ex, $ey);
}
# Les branches tendent vers le ciel ; les longues retombent un peu sous leur poids.
sub limb {
    my ($x, $y, $a, $len, $w, $depth) = @_;
    return if $depth <= 0 || $len < 4 || $w < 0.6;
    $a += ($PI / 2 - $a) * 0.12 + (rnd() - 0.5) * 0.35;
    my ($ex, $ey) = seg($x, $y, $a, $len, $w, 0.35);
    # Chicot : branche cassée net, sans suite.
    return if $depth > 2 && rnd() < 0.07;
    limb($ex, $ey, $a + (rnd() - 0.5) * 0.25, $len * (0.72 + rnd() * 0.12), $w * 0.74, $depth - 1);
    my $side = rnd() < 0.5 ? -1 : 1;
    limb($ex, $ey, $a + $side * (0.45 + rnd() * 0.45), $len * (0.55 + rnd() * 0.15), $w * 0.55, $depth - 1);
    limb($ex, $ey, $a - $side * (0.4 + rnd() * 0.4), $len * (0.45 + rnd() * 0.15), $w * 0.45, $depth - 2) if rnd() < 0.35;
}
sub tree {
    my ($s, $H, $w) = @_;
    $seed = $s; %buckets = (); @box = (1e9, 1e9, -1e9, -1e9);
    my ($x, $y, $ang) = (0, 0, $PI / 2 + (rnd() - 0.5) * 0.12);
    # Racines qui s'agrippent au sol.
    seg(0, 0, $PI + 0.25 + rnd() * 0.3, $H * 0.05, $w * 0.7, 0.4); seg(0, 0, -0.25 - rnd() * 0.3, $H * 0.06, $w * 0.7, 0.4);
    my $trunkH = $H * (0.48 + rnd() * 0.14); my $parts = 6;
    for my $i (1 .. $parts) {
        my $ww = $w * (1 - 0.35 * $i / $parts);
        $ang += (rnd() - 0.5) * 0.16 + ($PI / 2 - $ang) * 0.25;
        ($x, $y) = seg($x, $y, $ang, $trunkH / $parts, $ww, 0.25);
        if ($i >= 3) {
            my $side = $i % 2 ? 1 : -1;
            if (rnd() < 0.25) { seg($x, $y, $ang + $side * (0.9 + rnd() * 0.4), $H * 0.03, $ww * 0.45, 0.2); }
            else { limb($x, $y, $ang + $side * (0.7 + rnd() * 0.4), $H * (0.12 + rnd() * 0.1), $ww * 0.5, 5); }
        }
    }
    my $limbs = 2 + int(rnd() * 2);
    for my $k (1 .. $limbs) {
        my $spread = ($k - ($limbs + 1) / 2) * (0.35 + rnd() * 0.2);
        limb($x, $y, $ang + $spread, $H * (0.16 + rnd() * 0.08), $w * 0.5, 7);
    }
    my $out = '';
    for my $bw (sort { $b <=> $a } keys %buckets) { $out .= qq{<path d="$buckets{$bw}" stroke-width="$bw"/>}; }
    my ($minx, $miny, $wd, $ht) = (f($box[0] - 2), f($box[1] - 2), f($box[2] - $box[0] + 4), f($box[3] - $box[1] + 4));
    return ("$minx $miny $wd $ht", $out, -$minx / $wd);
}
my @designs = ([311, 600, 16], [433, 600, 14], [557, 600, 18], [619, 600, 13], [743, 600, 15], [881, 600, 17]);
my $svg = qq{<svg xmlns="http://www.w3.org/2000/svg">\n<!-- Arbres morts de la forêt de l'accueil (hero.html.twig, hero.css). Couleur héritée (currentColor) : un même arbre sert au premier plan comme au loin. -->\n};
my @meta;
for my $i (0 .. $#designs) {
    my ($vb, $paths, $baseX) = tree(@{$designs[$i]});
    my $id = 'tree-' . ($i + 1);
    $svg .= qq{<symbol id="$id" viewBox="$vb"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">$paths</g></symbol>\n};
    my (undef, undef, $wd, $ht) = split / /, $vb;
    push @meta, sprintf('%s viewBox="%s" ratio=%.3f base=%.3f', $id, $vb, $wd / $ht, $baseX);
}
$svg .= "</svg>\n";
open my $o, '>', $ARGV[0] or die; print $o $svg; close $o;
print join("\n", @meta), "\n";
