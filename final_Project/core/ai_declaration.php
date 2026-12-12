<?php
// AI use: written with Claude's help; the figures are my own.
/**
 * AI declaration shown at the top of every page (Task 1.4 of the brief).
 * Edit the percentages and notes here; the banner partial (views/layout/ai_banner.php) reads them.
 */

const AI_OVERALL_ME = 70;
const AI_OVERALL_AI = 30;

const AI_IMPLICATIONS = 'Using AI let me deliver more features before the deadline, but AI code can hide mistakes, so I reviewed and tested every AI-assisted part and can explain how it works. Product images belong to Hisense and are used for demonstration only.';

/** Reusable groups of page declarations. */
function ai_declaration_groups(): array
{
    $css = 'The CSS styling of this page (layout, colours, mobile view), to make it look like a professional brand store while I focused on the backend.';
    return [
        'me' => [
            'me' => 100, 'ai' => 0,
            'ai_parts' => 'None. I built this page fully on my own.',
            'my_parts' => 'The whole page: the form, input validation, password hashing and checking, and the session logic. I did it myself because account security is the core of any store and I wanted to understand it completely.',
        ],
        'core' => [
            'me' => 80, 'ai' => 20,
            'ai_parts' => $css,
            'my_parts' => 'All the functionality: the form handling, validation, database queries and business rules. These are the core e-commerce features (products, brands, categories, cart and payment), so I built them myself to fully understand them.',
        ],
        'payment' => [
            'me' => 80, 'ai' => 20,
            'ai_parts' => $css,
            'my_parts' => 'The Paystack payment integration: starting the payment, verifying the transaction on the server with the secret key, checking the amount and reference, and creating the order. I did this myself because payment security is the most critical part of the store.',
        ],
        'account' => [
            'me' => 80, 'ai' => 20,
            'ai_parts' => $css,
            'my_parts' => 'The account logic: updating details, changing the password and deleting the account, built on my own login and registration code.',
        ],
        'browse' => [
            'me' => 70, 'ai' => 30,
            'ai_parts' => 'The CSS styling, and the newer extras on this page (ratings, wishlist heart, compare and Quick Buy buttons), which Claude helped me build. The product images were collected from the Hisense Ghana website by Claude.',
            'my_parts' => 'The product catalogue: loading products, categories and brands from the database, search, filters and the add-to-cart button.',
        ],
        'extra' => [
            'me' => 60, 'ai' => 40,
            'ai_parts' => 'Parts of this feature\'s code and its CSS. The brief asked for many features, so I used Claude to speed up the repetitive parts and to suggest the database design, so I could finish before the deadline.',
            'my_parts' => 'Most of the feature: I planned how it should work, wrote the majority of the code, connected it to my existing cart, order and admin code, and tested it.',
        ],
    ];
}

/** Which group each page belongs to, keyed by path from the project root. */
function ai_declaration_pages(): array
{
    return [
        'views/login.php' => 'me',
        'views/register.php' => 'me',

        'views/admin/brand.php' => 'core',
        'views/admin/category.php' => 'core',
        'views/admin/product.php' => 'core',
        'views/cart.php' => 'core',
        'views/checkout.php' => 'core',

        'views/payment.php' => 'payment',
        'views/payment_success.php' => 'payment',
        'views/payment_failed.php' => 'payment',

        'views/account/edit_account.php' => 'account',
        'views/account/change_pass.php' => 'account',
        'views/account/delete_account.php' => 'account',

        'index.php' => 'browse',
        'views/home.php' => 'browse',
        'views/all_products.php' => 'browse',
        'views/search_results.php' => 'browse',
        'views/single_product.php' => 'browse',

        // Everything else (wishlist, compare, sales seasons, other admin pages, after-sales,
        // trade portal, order tracking, invoices) falls back to 'extra'.
    ];
}

/** Declaration for the page being served. */
function ai_declaration_for_current_page(): array
{
    $script = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '';
    $root   = realpath(APP_ROOT) ?: APP_ROOT;
    $rel    = ltrim(str_replace('\\', '/', substr($script, strlen($root))), '/');

    $groups = ai_declaration_groups();
    $key    = ai_declaration_pages()[$rel] ?? 'extra';
    return $groups[$key];
}
