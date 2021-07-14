<?php 
        
defined('BASEPATH') OR exit('No direct script access allowed');
        
class C_Login extends CI_Controller {


	public function loging()
	{
		
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		$fila = $this->M_login->isUser($json_php->{'user'});

		if ($fila != null) {
			$contrasenia= $fila -> pass;
			if($contrasenia == md5($json_php->{'pass'})){
				echo "Redireccionando..........";
				$data['uid']=$fila-> id_usuario;
				$data['user']=$fila-> user;
				$data['tipo']=$fila-> role;
				$data['login']=true;
           		$this->session->set_userdata($data);
			}else{
				echo "La contraseña es incorrecta.";
			}
		}else{
			echo "El usuario no existe en el sistema.";
		}
		
	}
	public function logout(){
		$this->session->sess_destroy();
		echo"Saliendo";
	}
}
        
    /* End of file  C_Login.php */
        
                            