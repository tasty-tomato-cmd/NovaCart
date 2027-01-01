<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="cart-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/order.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>My Cart</h2>
                <p class="sub-text">Review your items, then add your delivery details to place the order.</p>
                </div>
            </div>

            <div class="panel">
                <h3>Cart Items</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Seller</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cart-table-body">
                        <tr>
                            <td colspan="6" class="sub-text">Your cart is empty.</td>
                        </tr>
                    </tbody>
                </table>
                <p class="sub-text" style="margin-top: 10px;">Total quantity: <span id="cart-qty-text">0</span></p>
            </div>

            <div class="two-col">
                <div class="panel">
                    <h3>Order Summary</h3>
                    <p>Subtotal: <b>Tk <span id="sum-sub">0</span></b></p>
                    <p>Discount: <b class="text-green">- Tk <span id="sum-disc">0</span></b></p>
                    <p>Total: <b class="price-text">Tk <span id="sum-total">0</span></b></p>
                    <p class="sub-text">Coupon: <span id="cart-coupon">None</span> <button type="button" class="btn-light" id="clear-coupon" hidden>Remove</button></p>
                </div>

                <div class="panel">
                    <h3>Delivery & Payment</h3>
                    <label for="checkout-profile">Saved Delivery Profile</label>
                    <select id="checkout-profile"><option value="">Enter details below</option></select>
                    <label for="del-recipient">Recipient Name</label>
                    <input id="del-recipient" maxlength="100" placeholder="Name of the recipient">
                    <label for="del-address">Delivery Address</label>
                    <input type="text" id="del-address" placeholder="House, road, area, city">

                    <label>Phone Number</label>
                    <input type="text" id="del-phone" placeholder="01712345678">

                    <label>Payment Method</label>
                    <select id="del-payment">
                        <option>Cash on Delivery</option>
                        <option>bKash (demo)</option>
                        <option>Nagad (demo)</option>
                        <option>Card (demo)</option>
                    </select>

                    <label>Order Note (Optional)</label>
                    <input type="text" id="del-note" placeholder="e.g. Fragile items, deliver after 5 PM">

                    <p class="sub-text">Demo payment options require no payment credentials.</p>
                    <button id="place-order" type="button" onclick="submitOrder()">Place Order</button>
                </div>
            </div>
        </div>
