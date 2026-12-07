<!DOCTYPE html>
<html>
<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.assets/legacy/js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>

</head>
<body>
    <form ng-app="myApp" ng-controller="namesCtrl" name="myForm">
        <label>{{nbrestant}}</label><br/>
        dernier lu :  {{fichier}}
    </form>

    <script>

function Event(name){
  this.name = name;
  this.callbacks = [];
}
Event.prototype.registerCallback = function(callback){
  this.callbacks.push(callback);
}

function Reactor(){
  this.events = {};
}

Reactor.prototype.registerEvent = function(eventName){
  var event = new Event(eventName);
  this.events[eventName] = event;
};

Reactor.prototype.dispatchEvent = function(eventName, eventArgs){
  this.events[eventName].callbacks.forEach(function(callback){
    callback(eventArgs);
  });
};

Reactor.prototype.addEventListener = function(eventName, callback){
  this.events[eventName].registerCallback(callback);
};
var reactor = new Reactor();



        var urlapplication = window.location.protocol + '//' + window.location.host;

        var app = angular.module('myApp', []);

        app.controller('namesCtrl', function ($scope, $http) {
            var url = 'LectureSuivant.php';

            $scope.nbrestant=100;
            $scope.fichier="";

           // $scope.index = 1000000;
            





                
           
            
            $scope.getNext = function()
            {
                // if ( $scope.index>0) {

                if (true) {
                    if ($scope.nbrestant>0) {
                        $http.get(url) .then(function (response) {

                            try {
                                
                                $scope.nbrestant = response.data.nb;
                                $scope.fichier = response.data.fichier;
                                $scope.getNext();
                            }
                            catch(err) {
                                //console.log(err);
                            }
                                                        
                        

                        },
                        function(response) {
                                console.log(response);
                                $scope.getNext();
                            }
                        );
                    }
                    $scope.index =  $scope.index-1;
                }
            } 

            $scope.getNext();
            

        });

        



    </script>
</body>
</html>
