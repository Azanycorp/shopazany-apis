<?php

use App\Http\Controllers\Api\B2B\B2BAccountController;
use App\Http\Controllers\Api\B2B\B2BBuyerController;
use App\Http\Controllers\Api\B2BController;
use App\Http\Controllers\Api\B2BSellerController;
use Illuminate\Support\Facades\Route;

Route::middleware('validate.header')
    ->group(function (): void {
        Route::middleware(['throttle:apis'])->group(function (): void {
            Route::prefix('b2b/connect')
                ->controller(B2BAccountController::class)
                ->group(function (): void {
                    Route::post('/login', 'login')
                        ->middleware('throttle:auth');
                    Route::post('/login/verify', 'loginVerify')
                        ->middleware('throttle:verification');
                    Route::post('/seller/signup', 'signup')
                        ->middleware('throttle:registration');
                    Route::post('/forgot/password', 'forgot')
                        ->middleware('throttle:password-reset');
                    Route::post('/reset/password', 'reset')
                        ->middleware('throttle:password-reset');
                    Route::post('/signup/resend', 'resendCode')
                        ->middleware('throttle:verification');
                    Route::post('/logout', 'logout');
                    Route::post('/verify', 'verify')
                        ->middleware('throttle:verification');

                    // Buyer Onboarding
                    Route::post('/buyer/signup', 'buyerOnboarding')
                        ->middleware('throttle:registration');
                });

            Route::prefix('b2b')->controller(B2BController::class)
                ->group(function (): void {
                    Route::post('/business/information', 'businessInformation');
                });

            Route::prefix('b2b')->controller(B2BController::class)->group(function (): void {
                Route::get('/banners', 'getBanners');
                Route::get('/client-logos', 'getClientLogos');
                Route::get('/social-links', 'getSocialLinks');
                Route::get('/promo-banners', 'promoBanners');
                Route::get('/blog', 'getBlogs');
                Route::get('/blog/details/{slug}', 'getBlogDetails');
                Route::get('/sliders', 'getSliders');
                Route::get('/page-banners/{page}', 'getPageBanners');
                Route::get('/product-by-subcategory', 'getProductsBySubcategoryId');
                Route::get('/products', 'getProducts');
                Route::get('/categories-products', 'getCategoryProducts');
                Route::get('/product-categories', 'allCategories');
                Route::get('/categories-list', 'getCategories');
                Route::get('/product-by-category/{slug}', 'categoryBySlug');
                Route::get('/best-selling-products', 'bestSellingProduct');
                Route::get('/best-selling-products-view-all', 'viewAllBestSellingProduct');
                Route::get('/featured-products', 'featuredProduct');
                Route::get('/featured-products-view-all', 'viewAllFeaturedProduct');
                Route::get('/search-products', 'searchProduct');
                Route::get('/product/{slug}', 'getProductDetail');
            });
        });

        Route::group(['middleware' => ['auth:api', 'auth.check', 'throttle:apis'], 'prefix' => 'b2b'], function (): void {
            // Seller
            Route::group(['middleware' => 'b2b_seller.auth', 'check.user.country', 'prefix' => 'seller'], function (): void {

                Route::controller(B2BSellerController::class)->group(function (): void {
                    // dashboard
                    Route::get('/dashboard', 'dashboard');
                    Route::get('/withdrawals', 'withdrawalHistory');
                    Route::post('/withdrawal-request', 'makeWithdrawalRequest')
                        ->middleware('throttle:payment');
                    Route::get('/earning-report', 'getEarningReport');

                    // rfqs
                    Route::prefix('rfq')->group(function (): void {
                        Route::get('/', 'allRfq');
                        Route::get('/details/{id}', 'rfqDetails');
                        Route::post('/reply-review', 'replyReview');
                        Route::post('/confirm-payment', 'confirmPayment')
                            ->middleware('throttle:payment');
                    });

                    // orders
                    Route::prefix('order')->group(function (): void {
                        Route::get('/details/{id}', 'orderDetails');
                        Route::post('/mark-as-shipped', 'shippOrder');
                        Route::post('/process-order', 'processOrder');
                        Route::post('/mark-as-delivered', 'markDelivered');
                        Route::post('/cancel-order', 'cancelOrder');
                        Route::post('/rate-order', 'rateOrder');
                        Route::post('/order-feeback', 'orderFeeback');
                    });

                    // payment method
                    Route::prefix('withdrawal-method')->group(function (): void {
                        Route::get('/', 'allWithdrawalMethods');
                        Route::post('/add', 'addWithdrawalMethod');
                        Route::get('/details/{id}', 'getWithdrawalMethod');
                        Route::post('/update/{id}', 'updateWithdrawalMethod');
                        Route::post('/make-default', 'makeDefaultAccount');
                        Route::delete('/delete/{id}', 'deleteWithdrawalMethod');
                    });

                    // profile
                    Route::get('/profile', 'profile');
                    Route::post('/edit-account', 'editAccount');
                    Route::patch('/change-password', 'changePassword');
                    Route::post('/edit-company', 'editCompany');

                    // Product
                    Route::prefix('product')->group(function (): void {
                        Route::post('/add', 'addProduct');
                        Route::get('/analytic/{user_id}', 'getAnalytics');
                        Route::get('/details/{product_id}/{user_id}', 'getProductById');
                        Route::post('/update', 'updateProduct');
                        Route::delete('/delete/{user_id}/{product_id}', 'deleteProduct');
                        Route::post('import', 'productImport');
                        Route::post('export/{user_id}/{type}', 'export');
                        Route::get('/{user_id}', 'getAllProduct');
                    });

                    // Shipping
                    Route::prefix('shipping')->group(function (): void {
                        Route::post('/', 'addShipping');
                        Route::get('/{user_id}', 'getAllShipping');
                        Route::get('/{user_id}/{shipping_id}', 'getShippingById');
                        Route::patch('/update/{shipping_id}', 'updateShipping');
                        Route::patch('/default/{user_id}/{shipping_id}', 'setDefault');
                        Route::delete('/delete/{user_id}/{shipping_id}', 'deleteShipping');
                    });
                });
            });

            // role switch
            Route::controller(B2BSellerController::class)->group(function (): void {
                Route::post('/switch-user-type', 'switchUserType');
            });

            // Buyer
            Route::group(
                [
                    'middleware' => 'b2b_buyer.auth',
                    'check.user.country',
                    'prefix' => 'buyer',
                    'controller' => B2BBuyerController::class,
                ],
                function (): void {

                    Route::post('add-quote', 'requestQuote');
                    Route::get('send-all-quotes', 'sendAllQuotes');
                    Route::post('send-rfq', 'sendSingleQuote');
                    Route::delete('remove-quote/{id}', 'removeQuote');
                    Route::post('request-review', 'reviewRequest');
                    Route::post('add-review', 'addReview');
                    Route::post('/add-to-wish', 'addTowishList');
                    Route::post('/like-product', 'likeProduct');
                    Route::delete('/wish/remove-item/{id}', 'removeItem');
                    Route::post('/wish/send-quote', 'sendFromWishList');
                    Route::get('quotes', 'allQuotes');
                    Route::get('/wish-list', 'wishList');
                    Route::get('rfq', 'getAllRfqs');
                    Route::delete('delete-rfq/{id}', 'removeRfq');
                    Route::get('dashboard', 'dashboard');
                    Route::get('rfq-details/{id}', 'getRfqDetails');
                    Route::get('rfq-messages/{id}', 'getRfqMessages');

                    Route::get('orders', 'allOrders');
                    Route::get('order-details/{id}', 'getOrderDetails');

                    // profile
                    Route::get('/profile', 'profile');
                    Route::post('/edit-account', 'editAccount');
                    Route::patch('/change-password', 'changePassword');
                    Route::post('/change-2fa', 'change2Fa');
                    Route::get('/company-info', 'companyInfo');
                    Route::post('/edit-company', 'editCompany');

                    // Shipping address
                    Route::prefix('shipping-address')->group(function (): void {
                        Route::get('/', 'allShippingAddress');
                        Route::post('/add', 'addShippingAddress');
                        Route::get('/details/{id}', 'getShippingAddress');
                        Route::post('/update/{id}', 'updateShippingAddress');
                        Route::post('/make-default/{id}', 'setDefaultAddress');
                        Route::delete('/delete/{id}', 'deleteShippingAddress');
                    });
                }
            );
        });
    });
