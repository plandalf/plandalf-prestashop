<?php
define('_PS_VERSION_', '9.2.2');
require __DIR__ . '/../plandalf/PlandalfElement.php';

function check($condition, $case)
{
    if (!$condition) {
        throw new RuntimeException($case);
    }
}

foreach (['admin.plandalf.dev', 'a.shop-2.plandalf.dev'] as $host) {
    check(PlandalfElement::validHost($host), $host);
}
foreach (['', 'plandalf.dev', 'a.plandalf.dev:443', 'x.plandalf.dev.evil', 'https://a.plandalf.dev', '-x.plandalf.dev', "a.plandalf.dev\n", [], null] as $host) {
    check(!PlandalfElement::validHost($host), 'invalid host');
}
check(PlandalfElement::slug('https://example.org/buy/a_B-1/?x=2#top') === 'a_B-1', 'link');
foreach (['a/b', '" onclick="', '<script>', 'https://example.com/', 'a%20b', []] as $bad) {
    check(PlandalfElement::slug($bad) === '', 'slug');
}
$row = ['enabled' => '1', 'slug' => 'course', 'label' => '<Buy & "go">', 'size' => '" x="', 'timer' => 'sale'] + PlandalfElement::EMPTY_ROW;
foreach (PlandalfElement::OPTIONS['open'] as $frame => $name) {
    $row['open'] = $frame;
    $html = PlandalfElement::render($row, 'test');
    check(strpos($html, 'data-plandalf-frame="' . $frame . '"') !== false, $name);
    check(strpos($html, 'class="btn btn-primary"') !== false && strpos($html, 'data-plandalf-apply-promo="sale"') !== false, 'button');
    check(strpos($html, '&lt;Buy &amp; &quot;go&quot;&gt;') !== false && strpos($html, 'size="&quot; x=&quot;"') !== false, 'escaping');
}
foreach (['open', 'show', 'place', 'kind', 'override', 'slug'] as $key) {
    check(PlandalfElement::render([$key => '<bad>'] + $row, 'live') === '', $key);
}
check(PlandalfElement::render(['enabled' => '0'] + $row, 'live') === '', 'disabled');
check(PlandalfElement::render(['kind' => 'checkout', 'place' => 'cms', 'override' => 'live'] + $row, 'test') === '<div data-plandalf-mount="course" data-plandalf-mode="live"></div>', 'inline');
foreach (PlandalfElement::OPTIONS['show'] as $frame => $name) {
    check(PlandalfElement::render(['kind' => 'timer', 'place' => 'product', 'show' => $frame] + $row, 'live') === '<div data-plandalf-promo="course" data-plandalf-frame="' . $frame . '"></div>', $name);
}
foreach (['home' => true, 'footer' => true, 'product' => false, 'cms' => false] as $place => $wrapped) {
    check((strpos(PlandalfElement::render(['place' => $place] + $row, 'live'), '<div class="container my-3 text-center text-xs-center"><button') === 0) === $wrapped, $place);
}
check(strpos(PlandalfElement::render(['kind' => 'timer', 'show' => 'bar'] + $row, 'live'), 'container') === false, 'floating timer');
foreach (['', '1', '1234567890'] as $id) {
    check(PlandalfElement::error(['product' => $id] + $row) === '', 'product id');
}
foreach (['0', '01', '-1', '1 or 1', "1\n", '12345678901', 'x'] as $id) {
    check(PlandalfElement::error(['product' => $id] + $row) !== '', 'bad product id');
}
check(PlandalfElement::error(['mode' => 'fake'] + PlandalfElement::DEFAULTS) !== '', 'mode');
check(PlandalfElement::error(['every' => 'fake'] + PlandalfElement::DEFAULTS) !== '', 'sitewide');
echo "Markup and validation passed.\n";
