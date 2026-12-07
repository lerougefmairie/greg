(function(angular) {
    'use strict';
  function LoginController($scope, $element, $attrs,$http) {
    var $ctrl = this;
  
    $scope.utilisateur = null;
    $scope.pseudo="";
    $scope.mdp="";
   
    $scope.Connexion = function() {
      if ($scope.pseudo!="" && $scope.mdp!="") {

          var url="./services/service.php/login"
          $http({
            method: 'POST',
            url: url,
            data:{pseudo:$scope.pseudo,mdp:$scope.mdp},
            headers: {
                'Content-Type': 'application/json'
            },
        
        })
        .then(function(response) {

            console.log(response);

            
            if (response.data.token) {
              $scope.logged = true;
              sessionStorage.setItem("JWTToken",response.data.token);
            } else {
              $scope.logged = false;
              sessionStorage.removeItem("JWTToken");
            }
            $scope.pseudo="";
            $scope.mdp="";
            self.location.reload();
        });
      }
        
    }
    $scope.Deconnexion = function(personne) {
        sessionStorage.removeItem("JWTToken");
        $scope.logged = false;
        $scope.pseudo="";
        $scope.mdp="";
        self.location.reload();
    }
    $scope.montrelogin=false;
    $scope.montreConnexion=()=>{
      $scope.montrelogin=true;
    }

    this.$onInit = function () {
        
        console.log("LoginController");
        $scope.logged = false;
        $scope.pseudo="";
        $scope.mdp="";
       
     
    } 
    $scope.estConnecte= function() {
     console.log(sessionStorage.getItem("JWTToken"));
      if (sessionStorage.getItem("JWTToken")!=null) {
        return true;//sessionStorage.getItem("JWTToken")!="null";
      } else {
        return false;
      }
      
      
    }


}
  
  angular.module('myApp').component('loginCtrl', {
    templateUrl: 'login.php',
    controller: LoginController,
    bindings: {
       
        
      }
  });
  })(window.angular);