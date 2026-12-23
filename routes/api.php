<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\B2BSellerController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\MailingListController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SellerController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('validate.header')
    ->group(function (): void {
        Route::middleware(['throttle:apis'])->group(function (): void {
            Route::prefix('connect')
                ->controller(AuthController::class)
                ->group(function (): void {
                    Route::post('/login', 'login')
                        ->middleware(['login.attempt', 'throttle:auth']);
                    Route::post('/login/verify', 'loginVerify')
                        ->middleware('throttle:verification');
                    Route::post('/signup', 'signup')
                        ->middleware('throttle:registration');
                    Route::post('/forgot/password', 'forgot')
                        ->middleware('throttle:password-reset');
                    Route::post('/reset/password', 'reset')
                        ->middleware('throttle:password-reset');
                    Route::post('/signup/resend', 'resendCode')
                        ->middleware('throttle:verification');
                    Route::post('/login/resend', 'loginResendCode')
                        ->middleware('throttle:verification');
                    Route::post('/logout', 'logout');
                    Route::post('/verify/email', 'verify')
                        ->middleware('throttle:verification');
                    Route::post('/seller/signup', 'sellerSignup')
                        ->middleware('throttle:registration');
                    Route::post('/affiliate/signup', 'affiliateSignup')
                        ->middleware('throttle:registration');

                    Route::prefix('mobile')
                        ->group(function () {
                            Route::post('/forgot/password', 'mobileForget')
                                ->middleware('throttle:password-reset');
                            Route::post('/reset/password', 'mobileReset')
                                ->middleware('throttle:password-reset');
                        });
                });

            Route::get('/country', [ApiController::class, 'country']);
            Route::get('/states/{country_id}', [ApiController::class, 'states'])->whereNumber('country_id');

            // Google Auth
            Route::controller(GoogleAuthController::class)
                ->group(function (): void {
                    Route::get('auth/google', 'redirectToGoogle');
                    Route::get('auth/google/callback', 'handleCallback');
                });
        });

        Route::controller(ApiController::class)
            ->middleware('throttle:public')
            ->group(function (): void {
                Route::get('/banners', 'slider');
                Route::get('/featured/categories', 'categories');
            });

        Route::get('/banks', [PaymentController::class, 'getBanks'])
            ->middleware('throttle:public');

        Route::prefix('user/category')
            ->controller(CategoryController::class)
            ->middleware('throttle:public')
            ->group(function (): void {
                Route::get('/all', 'categories');
                Route::get('/subcategory/{category_id}', 'getSubcategory')->whereNumber('category_id');
            });

        Route::get('/user/seller/template', [SellerController::class, 'getTemplate'])
            ->middleware('throttle:public');
        Route::get('/b2b/seller/template', [B2BSellerController::class, 'getTemplate'])
            ->middleware('throttle:public');
        Route::get('/shop/country', [ApiController::class, 'getShopByCountry'])
            ->middleware('throttle:public');
        Route::get('/shop-by/country/{shop_country_id}', [ApiController::class, 'userShopByCountry'])
            ->middleware('throttle:public')
            ->whereNumber('shop_country_id');

        Route::controller(HomeController::class)
            ->middleware('throttle:public')
            ->group(function (): void {
                Route::get('/best/selling', 'bestSelling');
                Route::get('/category/{slug}', 'categorySlug');
                Route::get('/all/products', 'allProducts');
                Route::get('/featured/products', 'featuredProduct');
                Route::get('/pocket/friendly', 'pocketFriendly');
                Route::get('/recommended/products', 'recommendedProducts');
                Route::get('/single/product/{slug}', 'productSlug');
                Route::get('/top-brands', 'topBrands');
                Route::get('/brands', 'allBrands');
                Route::get('/units', 'allUnits');
                Route::get('/top-sellers', 'topSellers');
                Route::get('/top-products', 'topProducts');
                Route::get('/deals', 'getDeals');
                Route::get('/deal/{slug}', 'getDealDetail');
                Route::get('/flash/deals', 'flashDeals');
                Route::get('/flash/deal/{slug}', 'singleFlashDeal');
                Route::get('/search', 'search');

                Route::prefix('blog')
                    ->controller(BlogController::class)
                    ->group(function (): void {
                        Route::get('/', 'getAllBlogs');
                        Route::get('/details/{slug}', 'getBlogDetail');
                    });

                Route::prefix('seller')->group(function (): void {
                    Route::get('/{uuid}', 'sellerInfo');
                    Route::get('/{uuid}/category', 'sellerCategory');
                    Route::get('/{uuid}/reviews', 'sellerReviews');
                });
            });

        // Webhook Route
        Route::post('/payment/webhook', [PaymentController::class, 'webhook'])
            ->name('payment.webhook')
            ->middleware('throttle:webhook')
            ->withoutMiddleware('validate.header');

        // Approval URL Route
        Route::post('/payment/paystack/transfer/approve', [PaymentController::class, 'approveTransfer'])
            ->middleware('throttle:payment')
            ->withoutMiddleware('validate.header');

        Route::middleware(['auth:sanctum', 'auth.check', 'throttle:apis'])
            ->prefix('user')
            ->group(function (): void {
                // Biometric Login
                Route::post('/biometric-login', [AuthController::class, 'biometricLogin'])
                    ->middleware('throttle:auth')
                    ->withoutMiddleware(['auth:sanctum', 'auth.check']);

                // Product
                Route::post('product-review', [HomeController::class, 'productReview']);
                Route::post('/product/save-for-later', [HomeController::class, 'saveForLater']);
                // Move to Cart
                Route::post('/product/cart', [HomeController::class, 'moveToCart']);

                // Payment
                Route::prefix('payment')
                    ->controller(PaymentController::class)
                    ->group(function (): void {
                        // Paystack
                        Route::post('/paystack', 'processPayment')
                            ->middleware(['throttle:payment', 'tx.replay', 'burst.guard']);
                        Route::get('/verify/paystack/{user_id}/{reference}', 'verifyPayment')
                            ->middleware('throttle:payment');

                        // Account LookUp
                        Route::post('/account-lookup', 'accountLookup')
                            ->middleware('throttle:payment');

                        // Authorize.net
                        Route::post('/authorize', 'authorizeNetCard')
                            ->middleware(['throttle:payment', 'tx.replay', 'burst.guard']);

                        // Authorize.net for B2B
                        Route::post('/authorize-b2b', 'b2bAuthorizeNetCard')
                            ->middleware(['throttle:payment', 'tx.replay', 'burst.guard']);

                        // Payment Method
                        Route::get('/method/{country_id}', 'getPaymentMethod')->whereNumber('country_id');
                        // Shipping Agent
                        Route::get('/shipping-agents', 'getShippingAgents');
                    });

                // Subscription
                Route::prefix('subscription')
                    ->controller(SubscriptionController::class)
                    ->group(function (): void {
                        Route::get('/country/{country_id}', 'getPlanByCountry')->whereNumber('country_id');
                        Route::post('/payment', 'subscriptionPayment')
                            ->middleware(['throttle:payment', 'tx.replay', 'burst.guard']);
                        Route::get('/history/{user_id}', 'subscriptionHistory')->whereNumber('user_id');
                    });

                Route::controller(UserController::class)->group(function (): void {
                    Route::get('/profile', 'profile');
                    Route::post('/bank/account', 'bankAccount');
                    Route::delete('/remove/account', 'removeBankAccount');
                    Route::post('/withdraw', 'withdraw')
                        ->middleware(['check.wallet', 'throttle:payment', 'tx.replay', 'burst.guard']);

                    Route::post('/kyc', 'userKyc');
                    Route::post('/earning-option', 'earningOption');

                    Route::prefix('fcm/token')
                        ->group(function () {
                            Route::post('save', 'saveFCMToken');
                            Route::patch('remove', 'removeFCMToken');
                        });

                    Route::prefix('withdrawal')->group(function (): void {
                        Route::post('/', 'addMethod');
                        Route::get('/history/{user_id}', 'withdrawalHistory')->whereNumber('user_id');
                        Route::get('/method/{user_id}', 'withdrawalMethod')->whereNumber('user_id');
                        Route::post('/request', 'withdrawalRequest')
                            ->middleware(['throttle:payment', 'tx.replay', 'burst.guard']);
                    });

                    Route::prefix('affiliate')->group(function (): void {
                        Route::get('/dashboard-analytic/{user_id}', 'dashboardAnalytic')
                            ->whereNumber('user_id');
                        Route::get('/transaction/{user_id}', 'transactionHistory')->whereNumber('user_id');
                        Route::post('/payment-method', 'addPaymentMethod');
                        Route::get('/payment-method/{user_id}', 'getPaymentMethod')->whereNumber('user_id');
                        Route::get('/referral/management/{user_id}', 'referralManagement')->whereNumber('user_id');
                    });

                    Route::post('/biometric/setup', 'setupBiometric');
                    Route::post('/update-profile/{user_id}', 'updateProfile')
                        ->middleware('ensure.user')
                        ->whereNumber('user_id');
                    Route::post('/settings/{user_id}', 'changeSettings')->whereNumber('user_id');

                    // Switch Account
                    Route::post('/switch-account', 'switchAccount')->middleware('ensure.user');

                    // Delete Account
                    Route::delete('/delete-account/{user_id}', 'deleteAccount');
                });

                Route::middleware('ensure.user')
                    ->prefix('cart')
                    ->controller(CartController::class)
                    ->group(function (): void {
                        Route::get('/{user_id}', 'getCartItems')
                            ->whereNumber('user_id');

                        Route::post('/add', 'addToCart');

                        Route::delete('/{user_id}/clear', 'clearCart')
                            ->whereNumber('user_id');

                        Route::delete('/{user_id}/remove/{cart_id}', 'removeCartItem')
                            ->whereNumber('user_id')
                            ->whereNumber('cart_id');

                        Route::patch('/update-cart', 'updateCart');
                    });

                Route::middleware('check.user.country')
                    ->prefix('customer')
                    ->controller(CustomerController::class)
                    ->group(function (): void {
                        // Account and Dashboard Routes
                        Route::get('/account-overview/{user_id}', 'acountOverview')->whereNumber('user_id');
                        Route::get('/activity/{user_id}', 'activity')->whereNumber('user_id');
                        Route::get('/dashboard/analytic/{user_id}', 'dashboardAnalytics')->whereNumber('user_id');

                        // Order Routes
                        Route::get('/recent-orders/{user_id}', 'recentOrders')->whereNumber('user_id');
                        Route::get('/orders/{user_id}', 'getOrders')->whereNumber('user_id');
                        Route::get('/order/detail/{order_no}', 'getOrderDetail');
                        Route::post('/rate/order', 'rateOrder');

                        // Reward Point
                        Route::get('/reward/dashboard/{user_id}', 'rewardDashboard')->whereNumber('user_id');
                        Route::post('/redeem/point', 'redeemPoint');

                        // Reward partners (service)
                        Route::prefix('service')->group(function (): void {
                            Route::get('/', 'getServices');
                            Route::post('/purchase', 'purchaseService');
                            Route::get('/company/detail/{slug}', 'getCompanyDetail');
                            Route::get('/company', 'getCompanies');
                            Route::get('/by-category/{slug}', 'getServicesByCategory');
                            Route::get('/category', 'getCategories');
                            Route::get('/detail/{id}', 'getServiceDetail')->whereNumber('id');

                            Route::prefix('customer')->group(function (): void {
                                Route::get('/', 'getCustomers');
                            });
                        });

                        Route::post('/shipping', 'shipping');

                        // Support Route
                        Route::post('/support', 'support');

                        // Wishlist Routes
                        Route::post('/wishlist', 'wishlist');
                        Route::get('/wishlist/{user_id}', 'getWishlist')->whereNumber('user_id');
                        Route::get('/wishlist/single/{user_id}/{wishlist_id}', 'getSingleWishlist')
                            ->whereNumber('user_id')
                            ->whereNumber('wishlist_id');
                        Route::delete('/wishlist/remove/{user_id}/{wishlist_id}', 'removeWishlist')
                            ->whereNumber('user_id')
                            ->whereNumber('wishlist_id');

                        // Reedem promo
                        Route::post('/redeem/promo', 'redeemPromo');
                    });

                Route::post('customer/mailing/subscribe', [MailingListController::class, 'signup']);

                Route::middleware('check.user.country')
                    ->prefix('seller')
                    ->controller(SellerController::class)
                    ->group(function (): void {
                        // Business Information
                        Route::post('/business/information', 'businessInfo')
                            ->middleware('ensure.user');
                        Route::get('/dashboard/analytic/{user_id}', 'dashboardAnalytics')->whereNumber('user_id');

                        // Product Routes
                        Route::prefix('product')->group(function (): void {
                            Route::post('/create', 'createProduct')->middleware('ensure.user');

                            Route::post('/edit/{product_id}/{user_id}', 'updateProduct')
                                ->whereNumber('product_id')
                                ->whereNumber('user_id')
                                ->middleware('ensure.user');

                            Route::get('/{user_id}', 'getProduct')
                                ->whereNumber('user_id')
                                ->middleware('ensure.user');

                            Route::get('/top-selling/{user_id}', 'topSelling')
                                ->whereNumber('user_id')
                                ->middleware('ensure.user');

                            Route::delete('/delete/{product_id}/{user_id}', 'deleteProduct')
                                ->whereNumber('product_id')
                                ->whereNumber('user_id')
                                ->middleware('ensure.user');

                            Route::post('/import', 'productImport');

                            Route::get('/export/{user_id}/{type}', 'export')
                                ->middleware('ensure.user')
                                ->whereNumber('user_id')
                                ->whereIn('type', ['product', 'order']);

                            // Product Attributes
                            Route::prefix('attribute')->group(function (): void {
                                Route::post('/create', 'createAttribute');
                                Route::get('/{user_id}', 'getAttribute')
                                    ->whereNumber('user_id')
                                    ->middleware('ensure.user');
                                Route::get('/{id}/{user_id}', 'getSingleAttribute')
                                    ->whereNumber('id')
                                    ->whereNumber('user_id')
                                    ->middleware('ensure.user');
                                Route::patch('/edit/{id}/{user_id}', 'updateAttribute')
                                    ->whereNumber('id')
                                    ->whereNumber('user_id')
                                    ->middleware('ensure.user');
                                Route::delete('/delete/{id}/{user_id}', 'deleteAttribute')
                                    ->whereNumber('id')
                                    ->whereNumber('user_id')
                                    ->middleware('ensure.user');
                            });

                            Route::get('/{product_id}/{user_id}', 'getSingleProduct')
                                ->whereNumber('product_id')
                                ->whereNumber('user_id')
                                ->middleware('ensure.user');
                        });

                        // Orders Routes
                        Route::prefix('orders/{user_id}')
                            ->whereNumber('user_id')
                            ->group(function (): void {
                                Route::get('/', 'getAllOrders')
                                    ->middleware('ensure.user');
                                Route::get('/summary', 'getOrderSummary')
                                    ->middleware('ensure.user');
                                Route::get('/{id}', 'getOrderDetail')
                                    ->whereNumber('id');
                                Route::patch('/update-status/{id}', 'updateOrderStatus')
                                    ->whereNumber('id')
                                    ->middleware('ensure.user');
                            });

                        // Coupon
                        Route::middleware('ensure.user')
                            ->prefix('coupon')
                            ->group(function () {
                                Route::post('/create', 'createCoupon');
                                Route::get('/{user_id}', 'getCoupons')->whereNumber('user_id');
                                Route::get('/{user_id}/{id}', 'getCoupon')
                                    ->whereNumber('user_id')
                                    ->whereNumber('id');

                                Route::delete('/{user_id}/{id}/delete', 'deleteCoupon')
                                    ->whereNumber('user_id')
                                    ->whereNumber('id');
                            });
                    });
            });
    });

require __DIR__.'/b2b.php';
require __DIR__.'/agriecom.php';
