<?php
defined('ABSPATH') || exit;

// Widths balance the visual weight of compact symbols and long wordmarks.
$brands = [
    'lenovo.svg'    => ['Lenovo', 112],
    'dell.svg'      => ['Dell', 58],
    'hp.svg'        => ['HP', 55],
    'apple.svg'     => ['Apple', 42],
    'autodesk.svg'  => ['Autodesk', 146],
    'microsoft.svg' => ['Microsoft', 141],
    'huawei.png'    => ['Huawei', 132],
    'ruijie.svg'    => ['Ruijie Networks', 115],
    'tplink.svg'    => ['TP-Link', 111],
    'unv.svg'       => ['UNV (Uniview)', 102],
    'logitech.svg'  => ['Logitech', 113],
    'yealink.png'   => ['Yealink', 119],
    'apc.svg'       => ['APC by Schneider Electric', 90],
    'aruba.svg'     => ['HPE Aruba Networking', 146],
];
?>
<section class="tc-brands" id="brands" aria-labelledby="tc-brands-heading">
    <div class="tc-brands-copy">
        <h2 id="tc-brands-heading">Brands we work with</h2>
        <p>Looking for a specific device, software licence or network solution?</p>
        <a class="text-link" href="<?php echo esc_url(home_url('/contact/#contact-form')); ?>">Tell us what you need <?php echo tc_arrow(); ?></a>
    </div>
    <div class="tc-brands-window">
        <div class="tc-brands-track">
            <ul class="tc-brands-grid" role="list">
                <?php foreach ($brands as $file => [$label, $width]) : ?>
                    <li><img src="<?php echo esc_url(get_theme_file_uri('assets/brands/' . $file)); ?>" width="<?php echo (int) $width; ?>" alt="<?php echo esc_attr($label); ?>" loading="lazy" decoding="async"></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
