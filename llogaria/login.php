<?php




if($_SERVER['REQUEST_METHOD']=='POST') {

    $error=[];


// Email
    if(isset($_POST['email']) && !empty($_POST['email'])) {

        $email=filter_var($_POST['email'],FILTER_SANITIZE_EMAIL);

        if(!filter_var($_POST['email'],FILTER_VALIDATE_EMAIL)){
           $error[]="Ju lutemi te shenoni nje email valide!"; 
        }

    }
    else {
        $error[]="Ju lutemi te plotesoni fushen e email-it!";
    }

    // Password
    if(isset($_POST['password']) && !empty($_POST['password'])) {

        // Fjalëkalimi nuk ndryshohet (as htmlspecialchars, as strip_tags); krahasohet me hash-in.
        $password=(string) $_POST['password'];

    }
    else {
        $error[]="Ju lutemi te plotesoni fushen e password-it!";
    }
    
    



    if(count($error)>0) {

        foreach($error as $err) {
            echo "<p>".$err."</p>";
        }

    }
    else {

        include('../classes/User.php');
        $user=new User();
        $user->login($email,$password);
        

    }


}

?>