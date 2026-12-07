<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.20/css/dataTables.bootstrap4.min.css" />

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/dataTables.bootstrap4.min.js"></script>

    
</head>

<body>
    <div ng-app="myApp" ng-controller="namesCtrl" id="namesCtrl"> 

        <?php require __DIR__ . '/templates/_site_navbar.php'; ?>
          <div class="alert alert-danger" id="panelErreur" ng-show="erreur.length>0"> 

            <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a> 

            <span><i class="fas fa-exclamation-triangle"></i>&nbsp;<b>Erreur</b></span><br /> 

            <ul> 

                <li ng-repeat="e in erreur">{{e}} 

                </li> 

            </ul> 

        </div> 




        <div class="card card-primary" ng-show="!traitementEncours">
            <div class="card-header bg-primary text-light">
                Ajouter/modifier une compétition
            </div>
            <div class="card-body">
                <div class="form-group">
                    <div class="row">
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">
                            <label class="control-label">fichier :</label>
                            <input type="file" id="fichier" accept="application/xml" onchange="chargeFichier()"/>
                            
                            <div ng-show="epreuve.id!='0'">
                                <a href="services/service.php/fichier?id={{epreuve.id}}" target="_blank">{{epreuve.libfichier}}</a>
                                <button ng-click="reloadFile()" class="bnt btn-sm btn-primary"><i class="fa fa-recycle">&nbsp;recharger le fichier</i></button>
                            </div>
                        </div>
                        
                    </div>
                    <div class="row">
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">
                            <label class="control-label">libellé :</label>
                            <input ng-model="epreuve.libelle" class="form-control" style="width: 100%" />
                        </div>

                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">

                            <label class="control-label">lieu :</label>
                            <input ng-model="epreuve.lieu" class="form-control" style="width: 100%" />

                        </div>
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">

                            <label class="control-label">armes :</label>
                            <select ng-model="epreuve.armes" class="form-control">
                                <option ng-repeat="arme in armes" value="{{arme.id}}">{{arme.libelle}}</option>
                            </select>

                        </div>
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">

                            <label class="control-label">categories :</label>
                            <select ng-model="epreuve.categorie" class="form-control">
                                <option ng-repeat="categorie in categories" value="{{categorie.id}}">{{categorie.libelle}}
                                </option>
                            </select>

                        </div>
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">

                            <label class="control-label">genre :</label>
                            <select ng-model="epreuve.sexe" class="form-control">
                                <option ng-repeat="genre in genres" value="{{genre.id}}">{{genre.libelle}}</option>
                            </select>

                        </div>
                       
                        <div class="col-12 col-sm-12 col-md-6 col-lg-3">

                            <label class="control-label">Niveau :</label>
                            <select ng-model="epreuve.niveau" class="form-control">
                                <option ng-repeat="genre in niveaux" value="{{genre.id}}">{{genre.libelle}}</option>
                            </select>

                        </div>

                    </div>
                </div>

            </div>

            <div class="card-footer">
                <a href="#" ng-click="enregistre()" class="btn btn-sm btn-primary">&nbsp;Enregister</a> &nbsp;

                <a href="ChercheEpreuve.php" class="btn btn-sm btn-default">&nbsp;Annuler</a> &nbsp;

            </div>
        </div>

        <div class="alert alert-info" ng-show="traitementEncours">
            <label>Traitement en cours, veuillez patienter</label>
        </div>


       


    </form>

    <script>

        function chargeFichier()  {
           
            

            var microappscope = angular.element($("#namesCtrl")).scope(); 
            microappscope.chargeFichier();
               
               
        }



        var urlapplication = window.location.protocol + '//' + window.location.host;

        function getUrlVars() {
            var vars = [];
            var hashes = window.location.href.slice(window.location.href.indexOf('?') + 1).split('&');
            for (var i = 0; i < hashes.length; i++) {
                hash = hashes[i].split('=');
                vars.push(hash[0]);
                vars[hash[0]] = hash[1];
            }
            return vars;
        }


        var app = angular.module('myApp', []);




        app.controller('namesCtrl', function($scope, $http) {
            
            $scope.traitementEncours = false;

            if (!sessionStorage.JWTToken) {
                self.location = "accueil.php";
            }
            


            $scope.epreuve =  {id:"0",lieu:'',libelle:'',categorie:'0',arme:'0',genre:'0',niveau:'0',nomfichier:'',libfichier:''};



            $scope.fichier = {nom:'',mime:'',data:''};
            
            $scope.chargeListe = function () {
                var url = 'services/service.php/init';
               

                $http({
                    method: 'GET',
                    url: url,
                    headers : {
                        Authorization: 'Bearer '+sessionStorage.JWTToken 
                    }
                }).then(function (response) {
                      

                       
                        $scope.genres = response.data.genres;
                        $scope.categories = response.data.categories;
                        $scope.armes = response.data.armes;
                        $scope.equipes = response.data.equipes;
                        $scope.niveaux = response.data.niveaux;

                        

                    });
            }
            $scope.chargeListe();


            $scope.computeData=()=>{
                if ($scope.epreuve!=null) {
                    $scope.epreuve.sexe = $scope.epreuve.sexe.toString();
                    $scope.epreuve.armes = $scope.epreuve.armes.toString();
                    $scope.epreuve.categorie = $scope.epreuve.categorie.toString();
                    $scope.epreuve.discipline = $scope.epreuve.discipline.toString();
                }
            }


            $scope.recherche = function() {
                var url = 'services/service.php/epreuve?id='+getUrlVars()["id"];
                $http({
                        method: 'GET',
                        url: url,
                        headers : {
                            Authorization: 'Bearer '+sessionStorage.JWTToken 
                        }
                    })
                    .then(function(response) {
                        
                        $scope.epreuve = response.data.epreuve;
                        
                        if ($scope.epreuve==null) {
                            $scope.epreuve =  {id:"0",lieu:'',libelle:'',categorie:'0',arme:'0',genre:'0',niveau:'0',nomfichier:'',libfichier:''};
                        } else  {
                            var tab = $scope.epreuve.nomfichier.replace("\\", "/").split('/');


                            $scope.epreuve.libfichier=tab[tab.length-1];
                        }
                        $scope.computeData();
                        console.log($scope.epreuve);
                    });
            }
            $scope.recherche();





            //charge et interprette le fichier pour remplir les champs
            $scope.chargeFichier = function() {
                $scope.fichier = {nom:'',mime:'',data:''};

                var url = 'services/service.php/charge?id='+$scope.epreuve.id;
                var reader = new FileReader();
                reader.addEventListener("load", function() {
                    
                    $scope.fichier.data = reader.result; 
                   

                    $http({
                        method: 'POST',
                        url: url,
                        data:{donnees:reader.result},
                        headers: {
                            Authorization: 'Bearer '+sessionStorage.JWTToken,
                            'Content-Type': 'application/json'
                        },
                        
                    })
                    .then(function(response) {

                        console.log(response);
                     
                        $scope.epreuve = response.data.epreuve;
                         $scope.computeData();

                    });

                });

                var inputFile = document.getElementById("fichier");
               
                if (inputFile.files.length==1) {
                    $scope.fichier.nom = inputFile.files[0].name; 
                    $scope.epreuve.nomfichier = inputFile.files[0].name; 
                    reader.readAsDataURL(inputFile.files[0]);
                }
               
                
            }

            $scope.enregistre=function() {
                
                var url = 'services/service.php/enregistre?id='+$scope.epreuve.id;
                $scope.erreur = [];
                var inputFile = document.getElementById("fichier");
                if (($scope.epreuve.id=="0" || $scope.epreuve.id=="0") && inputFile.files.length==0 ) {
                    $scope.erreur.push("Choisis un fichier.")
                }
                if ($scope.epreuve.lieu=='') {
                    $scope.erreur.push("Choisis un lieu.")
                }
                if ($scope.epreuve.libelle=='') {
                    $scope.erreur.push("Choisis un libellé.")
                }
                if ($scope.epreuve.categorie=='0' || $scope.epreuve.categorie==0) {
                    $scope.erreur.push("Choisis un catégorie.")
                }
                if ($scope.epreuve.sexe=='-1' || $scope.epreuve.sexe==-1) {
                    $scope.erreur.push("Choisis un genre.")
                }
                if ($scope.epreuve.armes=='0' || $scope.epreuve.armes==0) {
                    $scope.erreur.push("Choisis un genre.")
                }
                if ($scope.erreur.length==0) {
                    $scope.traitementEncours = true;
                        $http({
                            method: 'POST',
                            url: url,
                            data:{epreuve:$scope.epreuve,donnees:$scope.fichier},
                            headers: {
                                Authorization: 'Bearer '+sessionStorage.JWTToken,
                                'Content-Type': 'application/json'
                            },
                        
                        })
                        .then(function(response) {

                            /*console.log(response);
                            var para = document.getElementById("para");*/
                            //para.innerHTML=response.data;
                            self.location = 'ChercheEpreuve.php';
                            $scope.traitementEncours = false;

                        },
                        (error)=>{
                            $scope.traitementEncours = false;
                            console.error(error);
                        });
                    
                }
            }
            $scope.reloadFile=()=>{
                var url = 'services/service.php/rechargeFichier?id='+$scope.epreuve.id;
                $scope.traitementEncours = true;
                $http({
                            method: 'GET',
                            url: url,
                            
                            headers: {
                                Authorization: 'Bearer '+sessionStorage.JWTToken,
                                'Content-Type': 'application/json'
                            },
                        
                        })
                        .then(function(response) {

                            /*console.log(response);
                            var para = document.getElementById("para");*/
                            //para.innerHTML=response.data;
                            self.location = 'ChercheEpreuve.php';


                        },
                        (error)=>
                        {
                            $scope.traitementEncours = false;
                            console.error(error);
                        });
            }

        });
    </script>
</body>

</html>
