<!DOCTYPE html>
<html>

<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
   <!--<link href="assets/legacy/css/bootstrap.css" rel="stylesheet" />--> 
   <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w==" crossorigin="anonymous" />
    <script src="https://cdn.datatables.net/1.10.20/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/dataTables.bootstrap4.min.js"></script>
</head>

<body>
    <script>
        var urlapplication = window.location.protocol + '//' + window.location.host;

        var pere=0;
        var fils=[];

        function changeFils(id,checked) {

        
            var microappscope = angular.element($("#myForm")).scope();
            
            

            if (checked) {
                microappscope.fils.push(id);
            } else {
                const isInTab = (element) => element == id;
                var pos = microappscope.fils.findIndex(isInTab);
                if (pos>-1) {
                    microappscope.fils.splice(pos,1);
                }
            }
            microappscope.$apply();
        }

        function changePere(id) {
            
            var microappscope = angular.element($("#myForm")).scope();
            microappscope.pere=id;
            microappscope.$apply();
            //pere=id;
        }         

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

        //var tableSportif = $('#tablesportif').DataTable( );

        app.controller('namesCtrl', function($scope, $http) {

            $scope.pere=0;
            $scope.fils=[];

            $scope.setPere = function(val) {
                $scope.pere=val;
                console.log($scope.pere);
            }

            $scope.admin =  sessionStorage.JWTToken!=null;

            $scope.etatRecherche = "Recherche en cours..."


            $scope.MontreTableSportif = function() {
                if ($scope.tablesportif != null) {
                    $scope.tablesportif.destroy();
                }
                $scope.tablesportif = $('#tablesportif').DataTable({
                    paging: false,
                    searching: false,
                    info: false,
                    order: [
                        [1, "asc"]
                    ],
                    language: {
                        "url": "//cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/French.json"
                    },
                    data: $scope.sportifs,


                    columns: [

                        {
                            data: null,
                            "orderable": false,className:'dt-body-center',title:'Voir',
                            "render": function(data, type, row, meta) {
                                return "<a href=\"sportif.php?id=" + data.id + "\"  title=\"" + data.nom + "\"><i class=\"far fa-eye\"></i></a>";
                            }

                        },

                        {data: null,render: "nom",title: 'Nom'},
                        {
                            data: null,
                            render: function(data, type, row, meta) {
                                if (type === 'sort') {
                                    return data.naissance;
                                }
                               
                                var d = data.naissance.toString().slice(0, 10).split('-');
                                if ($scope.admin==true) {
                                    return new Date(data.naissance).toLocaleDateString();
                                } else {
                                    return new Date(data.naissance).getFullYear();
                                }
                                //return d[2] + '/' + d[1] + '/' + d[0];
                               
                            },
                            title: 'naissance'
                        },
                        {data: null,render: "genre",title: 'Genre',className:'dt-body-center'},
                        {data: null,render: "club",title: 'Club',className:'dt-body-center'},
                        {data: null,render: function(data,type,row,meta) {
                            if ($scope.admin) {
                                return '<input type="radio" value="'+data.id+'" name="pere" onchange="changePere('+data.id+')">';
                            } else  {
                                return "";
                            }
                        },title: 'pere',
                            "orderable": false,visible:$scope.admin},
                        {data: null,render: function(data,type,row,meta) {
                            if ($scope.admin) {
                                return '<input type="checkbox" value="'+data.id+'" name="pere" onchange="changeFils('+data.id+',this.checked)">';
                            } else  {
                                return "";
                            }
                        },title: 'fils',
                            "orderable": false,visible:$scope.admin},
                      ]
                });
            };


            $scope.recherche = function() {

                /* $("#contenu").collapse('hide');
                 $("#alert").collapse('show');*/
                var url = './services/service.php/tireurs?nom=' + $scope.nom + '&club=' + $scope.club;

                $scope.etatRecherche = "Recherche en cours..."


                sessionStorage.setItem("nom", $scope.nom);
                sessionStorage.setItem("club", $scope.club);
                $http.get(url)
                    .then(function(response) {


                        console.log(response.data);
                        $scope.sportifs = response.data;

                        /*    $("#alert").collapse('hide');*/
                        $("#contenu").collapse('show');
                        $scope.etatRecherche = "";
                        $scope.MontreTableSportif();
                    });
            }

            $scope.reverse = false;
            $scope.sortKey = 'nom';
            $scope.sort = function(keyname) {

                $scope.sortKey = keyname; //set the sortKey to the param passed
                $scope.reverse = !$scope.reverse; //if true make it false and vice versa
            }



            $scope.currentPage = 1;
            $scope.pageSize = 250;


            $scope.nom = "";
            $scope.club = "";

            if (sessionStorage.nom != null && sessionStorage.nom != "") {
                $scope.nom = sessionStorage.nom;
            }
            if (sessionStorage.club != null && sessionStorage.club != "") {
                $scope.club = sessionStorage.club;
            }
            $scope.recherche();

            console.log(sessionStorage);

            $scope.lierTireurs = function() {

                var r = confirm("Voullez vous lier ou délier les tireurs");

                if (r==true) {
                    
                    $http({
                            method: 'POST',
                            url: "./services/service.php/liaison",
                            data:{ pere: $scope.pere, fils: $scope.fils},
                            headers: {
                                Authorization: 'Bearer '+sessionStorage.JWTToken,
                                'Content-Type': 'application/json'
                            },
                           
                        
                        })
                        .then(function(response) {
                            $scope.recherche();
                            


                        });
                }
            }   




        });
    </script>
<script src="assets/legacy/js/login.js?ver=2.0"></script>





    <form ng-app="myApp" ng-controller="namesCtrl" id="myForm">
       
<?php require __DIR__ . '/templates/_site_navbar.php'; ?>
        
  <div class="container-fluid">
        <div class="card">
            <h4 class="card-header">
                Rechercher un tireur
            </h4>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                        <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Nom :</label>
                        <input ng-model="nom" class="form-control" style="width: 100%"  autocomplete="aucun" />
                    </div>

                    <div class="col-12 col-sm-12 col-md-6 col-lg-3" style="margin-bottom: 15px;">
                        <label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Club :</label>
                        <input ng-model="club" class="form-control" style="width: 100%" autocomplete="nomduclub"/>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="#" ng-click="recherche()" class="btn btn-sm btn-success">&nbsp;Rechercher</a> &nbsp;
                <labe>{{etatRecherche}}</labe>
            </div>
        </div>
        <div id="contenu" class="collapse">
            <table id="tablesportif" class="table table-striped table-bordered">
            <thead>
                    <tr>
                    <th style="width: 1%"></th>
                    <th></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    <th></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    </tr>
                </thead>
            </table>
       </div>
       <button class="btn btn-sm btn-primary" ng-show="admin && pere>0" ng-click="lierTireurs()">Lier les tireurs</button>
       <login-ctrl></login-ctrl>
  </div>

       
      
       
    </form>

    
</body>

</html>
