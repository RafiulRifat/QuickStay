<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Facility;
use App\Models\MultiImage;
use Intervention\Image\ImageManager;
use Carbon\Carbon;
use App\Models\RoomNumber;

class RoomController extends Controller
{

    public function EditRoom($id){
        $basic_facility = Facility::where('rooms_id', $id)->get();
        $multiimgs = MultiImage::where('rooms_id',$id)->get();
       
        $editData = Room::find($id);
        $allroomNo = RoomNumber::where('rooms_id',$id)->get();
        return view('backend.allroom.rooms.edit_rooms',compact('editData','basic_facility','multiimgs','allroomNo'));
    } //end method
   
    
    public function UpdateRoom(Request $request, $id){

        $request->validate([
            'price'=>['required','regex:/^[0-9]{1,7}(?:[.][0-9]{1,2})?$/D'],
            'total_adult'=>'required|integer|between:1,40','total_child'=>'nullable|integer|between:0,20',
            'discount'=>'nullable|integer|between:0,100','facility_name'=>'required|array|max:40',
            'facility_name.*'=>'string|max:100',
        ]);
        $room  = Room::findOrFail($id);
        $room->roomtype_id = $room->roomtype_id;
        $room->total_adult = $request->total_adult;
        $room->total_child = $request->total_child;
        $room->room_capacity = $request->room_capacity;
        $room->price = $request->price;

        $room->size = $request->size;
        $room->view = $request->view;
        $room->bed_style = $request->bed_style;
        $room->discount = $request->discount ?? 0;
        $room->short_desc = $request->short_desc;
        $room->description = $request->description; 
        /// Update Single Image 

        if($request->file('image')){

        $image = $request->file('image');
        $name_gen = $image->hashName();
        ImageManager::gd()->read($image->getPathname())->scaleDown(width: 1440)->save(public_path('upload/roomimg/'.$name_gen));
        $room['image'] = $name_gen; 
        }

        $room->save();
           //// Update for Facility Table 

           if($request->facility_name == NULL){

            $notification = array(
                'message' => 'Sorry! Not Any Basic Facility Select',
                'alert-type' => 'error'
            );
    
            return redirect()->back()->with($notification);

        } else{
            Facility::where('rooms_id',$id)->delete();
            $facilities = Count($request->facility_name);
            for($i=0; $i < $facilities; $i++ ){
                $fcount = new Facility();
                $fcount->rooms_id = $room->id;
                $fcount->facility_name = $request->facility_name[$i];
                $fcount->save();
            } // end for
        } // end else 



                //// Update Multi Image 

                if($room->save()){
                    $files = $request->multi_img;
                    if(!empty($files)){
                        $subimage = MultiImage::where('rooms_id',$id)->get()->toArray();
                        MultiImage::where('rooms_id',$id)->delete();
         
                    }
                    if(!empty($files)){
                        foreach($files as $file){
                            $imgName = $file->hashName();
                            $file->move(public_path('upload/roomimg/multi_img/'), $imgName);
                            $subimage['multi_img'] = $imgName;
        
                            $subimage = new MultiImage();
                            $subimage->rooms_id = $room->id;
                            $subimage->multi_img = $imgName;
                            $subimage->save();
                        }
        
                    }
                } // end if
        
                $notification = array(
                    'message' => 'Room Updated Successfully',
                    'alert-type' => 'success'
                );
        
                return redirect()->back()->with($notification); 

    }//End Method 



    public function MultiImageDelete($id){

        $deletedata = MultiImage::where('id',$id)->first();

        if($deletedata){

            $imagePath = public_path('upload/roomimg/multi_img/'.basename($deletedata->multi_img));

            // Check if the file exists before unlinking 
            if (file_exists($imagePath)) {
               unlink($imagePath);
               echo "Image Unlinked Successfully";
            }else{
                echo "Image does not exist";
            }

            //  Delete the record form database 

            MultiImage::where('id',$id)->delete();

        }

        $notification = array(
            'message' => 'Multi Image Deleted Successfully',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification); 

    }//End Method 









    
    public function StoreRoomNumber(Request $request,$id){
        $request->validate(['room_no' => 'required|string|max:32|unique:room_numbers,room_no', 'status' => 'required|in:Active,Inactive']);
        $room = Room::findOrFail($id);

        $data = new RoomNumber();
        $data->rooms_id = $id;
        $data->room_type_id = $room->roomtype_id;
        $data->room_no = $request->room_no;
        $data->status = $request->status;
        $data->save();

        $notification = array(
            'message' => 'Room Number Added Successfully',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification); 

    }//End Method 



    public function EditRoomNumber($id){

        $editroomno = RoomNumber::find($id);
        return view('backend.allroom.rooms.edit_room_no',compact('editroomno'));

    }//End Method 

    public function UpdateRoomNumber(Request $request, $id){

        $data = RoomNumber::findOrFail($id);
        $request->validate([
            'room_no' => ['required', 'string', 'max:32', \Illuminate\Validation\Rule::unique('room_numbers')->ignore($data)],
            'status' => 'required|in:Active,Inactive',
        ]);
        abort_if(\DB::table('unit_nights')->where('room_number_id', $id)
            ->where('stay_date', '>=', now('Asia/Dhaka')->toDateString())->exists(), 409);
        $data->room_no = $request->room_no;
        $data->status = $request->status;
        $data->save();

       $notification = array(
            'message' => 'Room Number Updated Successfully',
            'alert-type' => 'success'
        );

        return redirect()->route('room.type.list')->with($notification); 

    }//End Method 


    public function DeleteRoomNumber($id){

        abort_if(\DB::table('unit_nights')->where('room_number_id', $id)->exists()
            || \DB::table('booking_room_lists')->where('room_number_id', $id)->exists(), 409);
        RoomNumber::findOrFail($id)->delete();

        $notification = array(
            'message' => 'Room Number Deleted Successfully',
            'alert-type' => 'success'
        );

        return redirect()->route('room.type.list')->with($notification); 

    }//End Method

   

public function DeleteRoom(Request $request, $id)
{
    abort_if(\App\Models\Booking::where('rooms_id', $id)->exists()
        || RoomNumber::where('rooms_id', $id)->exists(), 409, 'Remove unbooked units first or retain this category for historical stays.');
    $room = Room::find($id);

    if (!$room) {
        return redirect()->back()->with([
            'message' => 'Room Not Found',
            'alert-type' => 'error'
        ]);
    }

    // Delete the main room image if it exists
    if (!empty($room->image) && file_exists(public_path('upload/roomimg/' . $room->image))) {
        @unlink(public_path('upload/roomimg/' . $room->image));
    }

    // Delete sub-images if they exist
    $subimages = MultiImage::where('rooms_id', $room->id)->get();
    foreach ($subimages as $subimage) {
        if (!empty($subimage->multi_img) && file_exists(public_path('upload/roomimg/multi_img/' . $subimage->multi_img))) {
            @unlink(public_path('upload/roomimg/multi_img/' . $subimage->multi_img));
        }
    }

    // Delete related records
    RoomType::where('id', $room->roomtype_id)->delete();
    MultiImage::where('rooms_id', $room->id)->delete();
    Facility::where('rooms_id', $room->id)->delete();
    

    // Delete the room
    $room->delete();

    // Prepare notification
    return redirect()->back()->with([
        'message' => 'Room Deleted Successfully',
        'alert-type' => 'success'
    ]);
}





  
}
