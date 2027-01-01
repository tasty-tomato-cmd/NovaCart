<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="shop-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/search.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>Shop Products</h2>
                <p class="sub-text">Browse products from NovaCart sellers and add them to your cart.</p>
                </div>
            </div>

            <div class="filter-bar" id="shop-filters"></div>
            <input type="search" id="search-box" class="search-box" placeholder="Search product..." aria-label="Search products">
            <div class="product-grid" id="product-grid"></div>
        </div>
