<?php
/*
Template Name: Terms of Service
*/
defined('ABSPATH') || exit;
wp_enqueue_style('techcloud-terms', get_theme_file_uri('assets/terms.css'), ['techcloud-rich'], filemtime(get_theme_file_path('assets/terms.css')));
$is_document = isset($_GET['terms_view']) && $_GET['terms_view'] === 'document';
get_header();
the_post();
$url = get_permalink();
$document_url = add_query_arg('terms_view', 'document', $url);
$total_pages = 37;
$requested_page = filter_input(INPUT_GET, 'terms_sheet', FILTER_VALIDATE_INT);
$sheet = max(1, min($total_pages, $requested_page ?: 1));
?>
<main id="main" class="terms-main wrap">
    <header class="terms-mast">
        <nav aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> <span aria-hidden="true">/</span> Terms of Service</nav>
        <h1><?php the_title(); ?></h1>
        <p>Last updated <time datetime="2026-12-14">14 December 2026</time></p>
    </header>
    <nav class="terms-views" aria-label="Reading format">
        <a href="<?php echo esc_url($url); ?>" <?php if (!$is_document) echo 'aria-current="page"'; ?>>Web version</a>
        <a href="<?php echo esc_url($document_url); ?>" <?php if ($is_document) echo 'aria-current="page"'; ?>>Document version</a>
    </nav>
    <?php if ($is_document) : ?>
        <section class="terms-viewer" aria-label="Original Terms of Service document" id="document-page">
            <div class="terms-tools">
                <form action="<?php echo esc_url($url . '#document-page'); ?>" method="get">
                    <input type="hidden" name="terms_view" value="document">
                    <label for="terms-sheet">Page</label>
                    <input type="number" min="1" max="<?php echo $total_pages; ?>" name="terms_sheet" id="terms-sheet" value="<?php echo $sheet; ?>" required>
                    <span>of <?php echo $total_pages; ?></span>
                    <button type="submit">Go</button>
                </form>
                <nav aria-label="Document pages">
                <?php foreach ([-1 => 'Previous', 1 => 'Next'] as $offset => $label) :
                    $target = $sheet + $offset;
                    $enabled = $target >= 1 && $target <= $total_pages; ?>
                    <a data-step="<?php echo $offset; ?>" <?php if ($enabled) : ?>href="<?php echo esc_url(add_query_arg('terms_sheet', $target, $document_url) . '#document-page'); ?>"<?php else : ?>aria-disabled="true"<?php endif; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
                </nav>
                <span class="screen-reader-text" role="status" data-page-status></span>
            </div>
            <div class="terms-paper">
                <input type="checkbox" id="terms-zoom"><label for="terms-zoom">Enlarge page</label>
                <div class="terms-canvas" tabindex="0" role="region" aria-label="Document page <?php echo $sheet; ?>. Choose Web version for accessible text.">
                    <img width="1275" height="1650" src="<?php echo esc_url(get_theme_file_uri(sprintf('assets/terms-20261214/page-%02d.webp', $sheet))); ?>" alt="Original document, page <?php echo $sheet; ?> of <?php echo $total_pages; ?>" draggable="false">
                </div>
            </div>
        </section>
        <?php
        // Bind the document controls as soon as their markup is parsed.
        wp_print_inline_script_tag(file_get_contents(get_theme_file_path('assets/terms-viewer.js')), ['data-cfasync' => 'false', 'data-nowprocket' => 'true']);
        ?>
    <?php else : ?>
        <div class="terms-layout">
            <nav class="terms-index" aria-label="Sections in these terms">
                <details id="terms-contents">
                    <summary>Contents</summary>
                    <ol><?php foreach (parse_blocks(get_the_content()) as $block) :
                        if ($block['blockName'] !== 'core/heading' || empty($block['attrs']['anchor'])) continue;
                        $heading = wp_strip_all_tags($block['innerHTML']); ?>
                        <li><a href="#<?php echo esc_attr($block['attrs']['anchor']); ?>"><?php echo esc_html(trim($heading)); ?></a></li>
                    <?php endforeach; ?></ol>
                </details>
            </nav>
            <article class="terms-copy" aria-label="Terms of Service"><?php echo do_blocks(get_the_content()); ?></article>
        </div>
        <script data-cfasync="false" data-nowprocket="true">
        (() => {
            const contents = document.getElementById('terms-contents');
            const wide = window.matchMedia('(min-width: 900px)');
            const setLayout = () => { contents.open = wide.matches; };
            setLayout();
            wide.addEventListener('change', setLayout);
            contents.addEventListener('click', event => {
                if (!wide.matches && event.target.closest('a')) contents.open = false;
            });
        })();
        </script>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
