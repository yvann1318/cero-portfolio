#!/usr/bin/env perl
# Génère templates/components/nail-divider.html.twig : positions des clous, croix et gouttes.
# Usage : perl resources/generators/nail-divider-gen.pl > templates/components/nail-divider.html.twig
use strict; use warnings; use utf8;
binmode STDOUT, ':encoding(UTF-8)';
use constant PI => 4 * atan2(1, 1);

my $ground = 176;
my $plant = $ground + 4;
my $length = 60;

# [x, inclinaison en degrés, échelle, rang de chute]
my @nails = (
    [55, -9, 1.6, 3], [190, 6, 1.85, 0], [335, -3, 1.7, 6], [470, 11, 1.5, 2], [600, -6, 2.0, 8],
    [735, 4, 1.6, 1], [870, -10, 1.75, 5], [1010, 7, 1.5, 7], [1145, -4, 1.7, 4],
);
my @crosses = (
    [122, 82, -4, 0.55, 0.15], [262, 70, 3, 0.62, 0.21], [402, 90, 0, 0.5, 0.27], [535, 74, -5, 0.6, 0.32],
    [668, 86, 4, 0.55, 0.38], [802, 72, -3, 0.62, 0.43], [940, 92, 5, 0.5, 0.49], [1078, 76, 0, 0.58, 0.55],
);
# Fissures : tracé pseudo-aléatoire mais fixe (graine), pour que chaque génération donne le même fichier.
srand(13);
my $slabBottom = 230;

# Une fissure part de la pointe vers un côté ($dir = -1 gauche, 1 droite) : segments irréguliers qui plongent un peu.
sub crack_points {
    my ($x, $y, $dir, $segments) = @_;
    my @points = ([$x, $y]);
    for (1 .. $segments) {
        my $length = 13 + rand(14);
        my $angle = (8 + rand(34)) * 3.14159265 / 180;
        $x += $dir * $length * cos($angle);
        $y = $y + $length * sin($angle) * (rand() < 0.25 ? -0.4 : 1);
        $y = $slabBottom - 4 if $y > $slabBottom - 4;
        $y = 179 if $y < 179;
        push @points, [$x, $y];
    }
    return @points;
}

my $fmt = sub { my $v = sprintf('%.2f', shift); $v =~ s/\.?0+$//; $v };

print <<'TWIG';
{#
    Séparateur entre deux sections, piloté par le défilement (--p de scroll-scenes.js, descent.css) : le filet du bas
    se dessine, les clous tombent du haut et s'y plantent l'un après l'autre (--d = moment de la chute), les croix
    inversées apparaissent entre eux ; à l'impact, des fissures partent de la pointe et se propagent dans la dalle.
    Formes dans ornaments.svg (nail, nail-dark, cross-inverted). Sans JavaScript ou en mouvement réduit : scène figée, complète.
    Fichier généré par resources/generators/nail-divider-gen.pl : régénérer plutôt que retoucher à la main.
#}
{% set sprite = asset('/assets/images/ornaments.svg') %}
<div class="nail-divider" aria-hidden="true" data-progress data-progress-start="0.95" data-progress-end="0.35">
    <svg class="nail-divider__svg" viewBox="0 0 1200 230" preserveAspectRatio="xMidYMin slice" focusable="false">
TWIG

for my $i (0 .. $#crosses) {
    my ($x, $y, $r, $s, $d) = @{ $crosses[$i] };
    my $id = $i % 2 ? 'cross-inverted-dark' : 'cross-inverted';
    print qq{        <g class="nail-divider__cross" style="--d: $d"><g transform="translate($x $y) rotate($r) scale($s)"><use href="{{ sprite }}#$id" x="-14" y="0" width="28" height="70"/></g></g>\n};
}

my @cracks;
for my $i (0 .. $#nails) {
    my ($x, $r, $s, $rank) = @{ $nails[$i] };
    my $rad = $r * PI / 180;
    my $ty = $plant - $length * $s * cos($rad);
    my $tipX = $x - $length * $s * sin($rad);
    my $d = sprintf('%.2f', 0.05 + $rank * 0.07);
    my $id = $i % 2 ? 'nail-dark' : 'nail';
    printf qq{        <g class="nail-divider__nail" style="--d: %s"><g transform="translate(%s %s) rotate(%s) scale(%s)"><use href="{{ sprite }}#%s" x="-10" y="0" width="20" height="62"/></g></g>\n},
        $d, $x, $fmt->($ty), $r, $s, $id;
    push @cracks, [$tipX, $d];
}

# Dalle dessinée après les clous : elle recouvre leur pointe, plantée 4 unités sous le bord.
print qq{        <g class="nail-divider__ground"><rect class="nail-divider__slab" x="0" y="$ground" width="1200" height="} . ($slabBottom - $ground) . qq{"/><path class="nail-divider__edge" d="M0 $ground.5 H1200"/></g>\n};

# pathLength="1" : la longueur réelle n'importe pas, le CSS fait pousser chaque trait de 0 à 1 (stroke-dashoffset).
my $path = sub { 'M' . join(' L', map { $fmt->($_->[0]) . ' ' . $fmt->($_->[1]) } @_) };
for my $crack (@cracks) {
    my ($tipX, $d) = @$crack;
    my @lines;
    for my $dir (-1, 1) {
        my @main = crack_points($tipX, $ground + 1, $dir, 4 + int(rand(3)));
        push @lines, [$path->(@main), 'nail-divider__crack'];
        my $from = $main[1 + int(rand(2))];
        my @branch = crack_points($from->[0], $from->[1], $dir * (rand() < 0.5 ? 1 : -1), 3);
        push @lines, [$path->(@branch), 'nail-divider__crack nail-divider__crack--branch'];
    }
    print qq{        <g class="nail-divider__cracks" style="--d: $d">\n};
    print qq{            <path class="$_->[1]" d="$_->[0]" pathLength="1"/>\n} for @lines;
    print qq{        </g>\n};
}

print "    </svg>\n</div>\n";
