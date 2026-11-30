<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
   
    <?php
    require "bd/conexion.php";
    $name = "erick";
    $carrera_estudia = "T.S.U Desarrollo de Software Multiplataforma";
    echo "<h1>Hola Mundo</h1>";
    echo "<h2>Estas usando la version de PHP:". phpversion() ."</h2>";
    ?>
    <hr>
    <?php
    /*
    Despues de asignar un valor a la variable la podemos imprimir
    */ 
    echo "<h3> Mi nombre es: $name <br> Estudio: $carrera_estudia</h3>";
     ?>
     <?php 

     $x = 10;
     $y = 5;
     $z = '3';

     echo "<h3> La suma de $x + $y es: ". ($x + $y)."</h3> <br>";
     echo "<h3> La suma de $x + $y + $z es: ". ($x + $y + $z)."</h3";
    function multiplicar($a,$b){
        $resultado = $a * $b;
        echo "<h4> la multiplicacion de $a x $b es: $resultado </h4>";
        return $resultado;
    }
        echo "<h4> la multiplicacion de 3 x 3 es:". multiplicar(3,3)."</h4>";
        echo "<h4> la multiplicacion de $x x $y es:". multiplicar($x,$y)."</h4>";
        echo "<h4> la multiplicacion de 1250 x 325 es:". multiplicar(1250,325)."</h4>";


        // Alcance estatico
        function myTest(){
            static $w = 0;
            echo"$w <br>";
            $w++;
        }
    myTest();
    myTest();
    myTest();
    myTest();
    myTest();

    echo "<p> La varibale <strong> nombre </strong> es de tipo: </h4>";
    var_dump($name);
    echo "</p>";

    echo "<p> La varibale <strong> carrera_estudia </strong> es de tipo: </h4>";
    var_dump($carrera_estudia);
    echo "</p>";

    $fecha_nacimiento = date("2007/06/29");
    echo "<p> La varibale <strong> nombre </strong> es de tipo: </h4>";
    var_dump($fecha_nacimiento);
    echo "</p>";

    $fecha_hoy = date("Y/m/d");
    $edad_actual = $fecha_hoy - $fecha_nacimiento;
    echo "<p> La edad actual es: $edad_actual </p>";
    ?>
</body>
</html>