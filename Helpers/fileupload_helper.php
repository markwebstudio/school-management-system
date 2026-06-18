<?php
// view databse image or default image required -> foldername = logo, student etc.
 function view_image($folderName,$imageName)
    {
	 $defaultImage = 'public/uploads/compulsory/default.png';
        if (!empty($imageName)) {
			$folderPathFinal = 'public/uploads/'.$folderName.'/'.$imageName;
            $fullPath = FCPATH . $folderPathFinal;

            if (file_exists($fullPath)) {
                return base_url($folderPathFinal);
            }
        }

        return base_url($defaultImage);
    }

// upload image  required $file->upload file, $folderName->log, student etc., $oldImage = image name in db
    function upload_image($file, $folderName, $oldImage = null)
    {
		$uploadPath = 'public/uploads/'.$folderName.'/';
		$width = 200;
		$height = 200;
        if (!$file || !$file->isValid()) {
            return $oldImage;
        }

        if (!is_dir(FCPATH . $uploadPath)) {
            mkdir(FCPATH . $uploadPath, 0777, true);
        }

        // Delete old image
        if (!empty($oldImage) && file_exists(FCPATH . $uploadPath . $oldImage)) {
            unlink(FCPATH . $uploadPath . $oldImage);
        }

        $newName = time() . '_' . $file->getRandomName();
        $file->move(FCPATH . $uploadPath, $newName);

        // Resize image
        \Config\Services::image()
            ->withFile(FCPATH . $uploadPath . $newName)
            ->fit($width, $height, 'center')
            ->save(FCPATH . $uploadPath . $newName, 90);

        return $newName;
    }


?>