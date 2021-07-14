<?php 

defined('BASEPATH') OR exit('No direct script access allowed');
                        
class M_login extends CI_Model {
                        
	public function isUser($value='')
    {
      $this->db->where('user',$value);
        $result= $this->db->get('tb_usuarios');
        if ($result->num_rows()>0) {
          return $result->row();
        }else{
          return null;
        }
    }                          
                        
}
                        
/* End of file M_Model.php */
    
                        