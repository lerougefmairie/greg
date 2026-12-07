<!DOCTYPE html>
<html>
<head><?php require __DIR__ . '/templates/_favicon.php'; ?>
    <meta charset="utf-8" />
    <title>Greg 2.5</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
<meta http-equiv="Pragma" content="no-cache" />
<meta http-equiv="Expires" content="0" />
    <LINK rel="stylesheet" type="text/css" href="assets/legacy/css/Classement1.css" />
    <link href="assets/legacy/css/bootstrap.css" rel="stylesheet" />

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.6.9/angular.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w==" crossorigin="anonymous" />
    <script src="https://cdn.datatables.net/1.10.20/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.20/js/dataTables.bootstrap4.min.js"></script>
    
</head>
<body>
    <form ng-app="myApp" ng-controller="namesCtrl" name="myForm">

<?php require __DIR__ . '/templates/_site_navbar.php'; ?>
        
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h6 class="panel-title">{{sportif.prenom}} {{sportif.nom}}</h6></div>
                <div class="panel-body">
              
                        <label class="pull-left" ng-repeat="element in sportif.clubs track by $index">{{element}},&nbsp;</label>
                   <br/>
                    {{sportif.naissance | date:"yyyy"}}
                </div>
                    <div class="panel-footer">
                    <a href="javascript:montrematchs()" class="card-link">Voir les matchs</a>&nbsp; / &nbsp;
                    <a href="javascript:montrestats()" class="card-link">Voir les stats</a>
                </div>
            </div>
        </div>

        <div id="contenu" class="collapse">
            <table id="tablesportif" class="table table-striped table-bordered" style="width: 100%;">
                       <thead>
                    <tr>
                    <th style="width: 1%"></th>
                    <th></th>
                    <th></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    <th style="width: 1%"></th>
                    </tr>
                </thead>
               

            </table>
        </div>
    
    </form>

    <script>

        var urlapplication = window.location.protocol + '//' + window.location.host;
        function getUrlVars() {
            var vars = [], hash;
            var hashes = window.location.href.slice(window.location.href.indexOf('?') + 1).split('&');
            for (var i = 0; i < hashes.length; i++) {
                hash = hashes[i].split('=');
                vars.push(hash[0]);
                vars[hash[0]] = hash[1];
            }
            return vars;

        }



        function montrematchs() {
            self.location = "listematchs.php?id="+getUrlVars()["id"];
        }
        function montrestats() {
            self.location = "stats.php?id="+getUrlVars()["id"];
        }

        var app = angular.module('myApp', []);


       


        app.controller('namesCtrl', function ($scope, $http) {
                var url = './services/service.php/tireur?id='+getUrlVars()["id"];
                
                $scope.MontreTableSportif = function() {
                    if ($scope.tablesportif != null) {
                        $scope.tablesportif.destroy();
                    }
                    $scope.tablesportif = $('#tablesportif').DataTable({
                        paging: false,
                        info: false,
                        searching: false,
                        order: [
                            [3, "desc"]
                        ],
                        language: {
                            "url": "//cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/French.json"
                        },
                        data: $scope.sportif.competitions,


                        columns: [

                            {
                                data: null,
                                title: 'Voir',className:'dt-body-center',
                                "orderable": false,
                                "render": function(data, type, row, meta) {
                                    return "<a href=\"index.php?epreuve=" + data.id + "\"  title=\"" + data.nom + "\"><i class=\"far fa-eye\"></i></a>";
                                }

                            },

                            {data: null,render: "libelle",title: 'Libellé'},
                            {data: null,render: "lieu",title: 'Lieu'},
                            {
                                data: null,
                                render: function(data, type, row, meta) {
                                    if (type === 'sort') {
                                        return data.date;
                                    }
                                    var d = data.date.toString().slice(0, 10).split('-');

                                    return d[2] + '/' + d[1] + '/' + d[0];
                                },
                                title: 'date',className:'dt-body-center'
                            },
                            {data: null,render: "arme",className:'dt-body-center',title: 'Arme'},
                            {data: null,render: "sexe",className:'dt-body-center',title: 'Genre'},
                            {data: null,render: "categorie",className:'dt-body-center',title: 'Catégorie'},
                            {data: null,render: "club",className:'dt-body-center',title: 'Club'},
                            //{data: null,render: "pays",title: 'Pays'},
                            {data: null,render: "equipe",className:'dt-body-center',title: 'Equipe'},
                            {data: null,render: "classement",className:'dt-body-center',title: 'Classement'},
                        ]
                    });
                };

                
                
                $http.get(url)
                    .then(function (response) {


                       
                        $scope.sportif = response.data;
                        /*
                        var d = $scope.sportif.naissance.slice(0, 10).split('-');
                        $scope.sportif.naissance = d[2] + '/' + d[1] + '/' + d[0];*/
                        $scope.sportif.naissance = new Date($scope.sportif.naissance );
                        
                        $scope.MontreTableSportif();
                        $("#contenu").collapse();

                    });
           

            



           




        });



    </script>
</body>
</html>