<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Backend\TeamController;
use App\Http\Controllers\Backend\RoomTypeController;
use App\Http\Controllers\Backend\RoomController;
use App\Http\Controllers\Frontend\FrontendRoomController;
use App\Http\Controllers\Frontend\BookingController;








//Route::get('/', function () {
  //  return view('welcome');
//});

Route::get('/', [UserController::class, 'Index']);

Route::get('/dashboard', function () {
    $counts = \App\Models\Booking::where('user_id', auth()->id())
        ->selectRaw('stay_status, count(*) as total')->groupBy('stay_status')->pluck('total', 'stay_status');
    return view('frontend.dashboard.user_dashboard', compact('counts'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile', [UserController::class, 'UserProfile'])->name('user.profile');
    Route::post('/profile/store', [UserController::class, 'UserStore'])->name('profile.store');
    Route::post('/user/logout', [UserController::class, 'UserLogout'])->name('user.logout');
    Route::get('/user/change/password', [UserController::class, 'UserChangePassword'])->name('user.change.password');
Route::post('/password/change/password', [UserController::class, 'ChangePasswordStore'])->name('password.change.store');

});
require __DIR__.'/auth.php';

// Admin Group Middleware 
Route::middleware(['auth','roles:admin'])->group(function(){


Route::get('/admin/dashboard', [AdminController::class, 'AdminDashboard'])->name('admin.dashboard');
Route::post('/admin/logout', [AdminController::class, 'AdminLogout'])->name('admin.logout');
Route::get('/admin/profile', [AdminController::class, 'AdminProfile'])->name('admin.profile');
Route::post('/admin/profile/store', [AdminController::class, 'AdminProfileStore'])->name('admin.profile.store');
Route::get('/admin/change/password', [AdminController::class, 'AdminChangePassword'])->name('admin.change.password');
Route::post('/admin/password/update', [AdminController::class, 'AdminPasswordUpdate'])->name('admin.password.update');


}); // End Admin Group Middleware 



Route::get('/admin/login', [AdminController::class, 'AdminLogin'])->name('admin.login');
// Admin Group Middleware 
Route::middleware(['auth','roles:admin'])->group(function(){

    /// Team All Route 
   Route::controller(TeamController::class)->group(function(){
   
       Route::get('/all/team', 'AllTeam')->name('all.team');
       Route::get('/add/team', 'AddTeam')->name('add.team');
       Route::post('/team/store', 'StoreTeam')->name('team.store');
       Route::get('/edit/team/{id}', 'EditTeam')->name('edit.team');
       Route::post('/team/update', 'UpdateTeam')->name('team.update');
       Route::delete('/delete/team/{id}', 'DeleteTeam')->name('delete.team');
   
   });
   /// Book Area ALL Route
Route::controller(TeamController::class)->group(function(){
    Route::get('/book/area', 'BookArea')->name('book.area');
    Route::post('/book/area/update', 'BookAreaUpdate')->name('book.area.update');
});
  
/// RoomType All Route 
Route::controller(RoomTypeController::class)->group(function(){

    Route::get('/room/type/list', 'RoomTypeList')->name('room.type.list');
    Route::get('/add/room/type', 'AddRoomType')->name('add.room.type');
    Route::post('/room/type/store', 'RoomTypeStore')->name('room.type.store'); 
});




// Room ALL Route
Route::controller(RoomController::class)->group(function(){
    Route::get('/edit/room/{id}', 'EditRoom')->name('edit.room');
    Route::post('/update/room/{id}', 'UpdateRoom')->name('update.room');
    Route::delete('/multi/image/delete/{id}', 'MultiImageDelete')->name('multi.image.delete');
    Route::post('/store/room/no/{id}', 'StoreRoomNumber')->name('store.room.no');
    Route::get('/edit/roomno/{id}', 'EditRoomNumber')->name('edit.roomno');
    Route::post('/update/roomno/{id}', 'UpdateRoomNumber')->name('update.roomno');
    Route::delete('/delete/roomno/{id}', 'DeleteRoomNumber')->name('delete.roomno');
    
Route::delete('/delete/room/{id}', [RoomController::class, 'deleteRoom'])->name('delete.room');
});
 









// End Admin Group Middleware






   
   }); // End Admin Group Middleware 

   /// Room All Route 


   Route::controller(FrontendRoomController::class)->group(function () {
    Route::get('/rooms/', 'AllFrontendRoomList')->name('froom.all');
    Route::get('/room/details/{id}', 'RoomDetailsPage');
    Route::get('/bookings/', 'BookingSearch')->name('booking.search');  // Fixed typo here
    Route::get('/search/room/details/{id}', 'SearchRoomDetails')->name('search_room_details');
    Route::get('/check_room_availability/', 'CheckRoomAvailability')->name('check_room_availability');
});



// Auth Middleware User must have login for access this route 
Route::middleware(['auth'])->group(function(){

    /// CHECKOUT ALL Route 
Route::controller(BookingController::class)->group(function(){

   Route::post('/reservations/{reference}/dates','move')->whereUuid('reference');
   Route::get('/reservations', 'history')->name('reservations');


});





 /// Admin Booking All Route 
 Route::controller(BookingController::class)->group(function(){
 
    Route::get('/booking/list', 'BookingList')->middleware('roles:desk')->name('booking.list');
    Route::post('/staff/reservations/{reference}', [\App\Http\Controllers\Backend\FrontDeskController::class, 'update'])
        ->whereUuid('reference')->middleware('roles:desk')->name('desk.update');
    
      
});



}); // End Group Auth Middleware


Route::controller(\App\Http\Controllers\ConciergeController::class)->group(function(){
    Route::get('/services/{service}', 'catalogue');
    Route::middleware('auth')->group(function(){
        Route::post('/services/{service}', 'order')->middleware('throttle:20,1,services');
        Route::post('/orders/{id}', 'respond')->whereNumber('id');
        Route::match(['post','delete'],'/saved/{room}', 'save');
        Route::post('/reservations/{reference}/review','review')->whereUuid('reference');
    });
});


Route::middleware('auth')->prefix('operations')->controller(\App\Http\Controllers\OperationsController::class)->group(function(){
    Route::get('/', 'board');
    Route::get('/cash.csv','export');
    Route::post('/rooms/{id}','room')->whereNumber('id');
    Route::post('/reviews/{id}','publish')->whereNumber('id');
    Route::post('/rates','rates');
    Route::post('/access','assign');
});

Route::controller(BookingController::class)->middleware('throttle:40,1,stay')->group(function () {
   Route::post('/reservations/{reference}/simulate','simulate')->whereUuid('reference')->middleware('throttle:12,1,simulation');
   Route::get('/checkout/', 'Checkout')->name('checkout');
   Route::post('/checkout', 'CheckoutStore')->name('checkout.confirm');
   Route::get('/reservations/{reference}', 'receipt')->whereUuid('reference')->name('receipt');
   Route::post('/reservations/{reference}/cancel', 'cancel')->whereUuid('reference')->name('cancel');
   Route::post('/booking/store/', 'BookingStore')->name('user_booking_store');
});
