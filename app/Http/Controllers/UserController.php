<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function Index(){
        return view('frontend.index');
    }// End Method 

    public function UserProfile(){

        $id = Auth::user()->id;
        $profileData = User::find($id);
        return view('frontend.dashboard.edit_profile',compact('profileData'));

    }// End Method 




    public function UserStore(Request $request){
        $request->validate(['name'=>'required|string|max:100','email'=>['required','email','max:255',\Illuminate\Validation\Rule::unique('users')->ignore(auth()->id())],
            'phone'=>'nullable|string|max:32','address'=>'nullable|string|max:255']);

        $id = Auth::user()->id;
        $data = User::find($id);
        $data->name = $request->name;
        if ($data->email !== $request->email) $data->email_verified_at=null;
        $data->email = $request->email;
        $data->phone = $request->phone;
        $data->address = $request->address;

        if($request->file('photo')){
            $file = $request->file('photo');
            $previous=public_path('upload/user_images/'.basename($data->photo??''));
            if (is_file($previous)) unlink($previous);
            $filename = $file->hashName();  
            $file->move(public_path('upload/user_images'),$filename);
            $data['photo'] = $filename;

        }
        $data->save();

        $notification = array(
            'message' => 'User Profile Updated Successfully',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);

    }// End Method 





    public function UserLogout(Request $request){
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        $notification = array(
            'message' => 'User Logout Successfully',
            'alert-type' => 'success'
        );

        return redirect('/login')->with($notification);
    }// End Method




    public function UserChangePassword(){

        return view('frontend.dashboard.user_change_password');

    }// End Method


    public function ChangePasswordStore(Request $request){

        // Validation 
        $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed'
        ]);

        if(!Hash::check($request->old_password, auth::user()->password)){

            $notification = array(
                'message' => 'Old Password Does not Match!',
                'alert-type' => 'error'
            );
    
            return back()->with($notification);

        }

        /// Update The New Password 
        User::whereId(auth::user()->id)->update([
            'password' => Hash::make($request->new_password)
        ]);
        
        $notification = array(
            'message' => 'Password Change Successfully',
            'alert-type' => 'success'
        );

        return back()->with($notification); 

    }// End Method 









}

