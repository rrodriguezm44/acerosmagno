<?php
require_once __DIR__ . "/conexion.php";
require __DIR__ . "/fpdf.php";

$codigo = isset($_GET['codigo']) ? trim((string)$_GET['codigo']) : '';
if (!preg_match('/^\d{8}$/', $codigo)) {
    die("Error: Número de proforma no válido.");
}

date_default_timezone_set("America/La_Paz");

$dbh = Conexion::conectar();
if (!($dbh instanceof PDO)) {
    die("Error: No fue posible conectar con la base de datos.");
}

$queryProforma = $dbh->prepare(
    "SELECT nombre_cliente, observaciones, fecha_registro
     FROM proformas
     WHERE nro_boleta_pro = :codigo"
);
$queryProforma->execute([':codigo' => $codigo]);
$fila = $queryProforma->fetch(PDO::FETCH_ASSOC);
if (!$fila) {
    die("Error: No se encontró la proforma solicitada.");
}

$nombre = $fila['nombre_cliente'];
$fecha = date("d/m/Y", strtotime($fila['fecha_registro']));
$obs = isset($fila['observaciones']) ? $fila['observaciones'] : '';

$pdf = new FPDF("P", "mm", "Letter");
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 17);
$pdf->Cell(190, 5, utf8_decode('ACEROS MAGNO'), 0, 1, "C");
$pdf->SetFont('Arial', 'B', 15);
$pdf->Cell(190, 5, utf8_decode('Materiales de Construccion'), 0, 1, "C");
//$pdf->SetXY(160, 13);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(190, 5, utf8_decode('Tubos|Perfiles|Angulares|Plancas '), 0, 1, "C");
$pdf->SetXY(170, 12);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 5, utf8_decode('PROFORMA: ') . $codigo, 0, 1, "R");
$pdf->SetXY(10, 25);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(30, 5, '', 0, 1, "R");
$pdf->SetXY(170, 17);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(30, 5, '' , 0, 1, "R");
$pdf->SetXY(170, 21);
$pdf->Cell(30, 5, '', 0, 1, "R");
$pdf->Image(__DIR__ . "/images/aceros_mago_v3.png", 15, 8, 30, 20);
$pdf->SetXY(10, 34);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(18, 5, utf8_decode('Cliente:'), 0, 0, "L");
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(95, 5, utf8_decode($nombre), 0, 0, "L");
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(25, 5, utf8_decode('Fecha:'), 0, 0, "L");
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(30, 5, utf8_decode($fecha), 0, 1, "L");

//DATOS DEL CLIENTE Y LA VENTA 
// $pdf->SetXY(10, 32);
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->Cell(20, 5, utf8_decode('Raon Social:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(30, 5, utf8_decode($empresa), 0, 1, "L");
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->SetXY(10, 36);
// $pdf->Cell(20, 5, utf8_decode('Cliente:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(30, 5, utf8_decode($nombre), 0, 1, "L");
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->SetXY(10, 40);
// $pdf->Cell(30, 5, utf8_decode('Telefono:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(30, 5, utf8_decode($telefono), 0, 1, "L");
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->SetXY(10, 44);
// $pdf->Cell(20, 5, utf8_decode('Dirección:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(40, 5, utf8_decode($direccion) . ' | ' . 'Zona: ' . $zona, 0, 1, "L");
// $pdf->SetXY(145, 32);
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->Cell(10, 5, utf8_decode('NIT:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(30, 5, utf8_decode($nit), 0, 1, "L");
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->SetXY(100, 36);
// $pdf->Cell(25, 5, utf8_decode('Fecha de Venta:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(30, 5, utf8_decode($fecha), 0, 1, "L");
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->SetXY(145, 36);
// $pdf->Cell(25, 5, utf8_decode('Fecha de Entrega:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->SetXY(100, 40);
// $pdf->Cell(20, 5, utf8_decode('Vendedor:'), 0, 0, "L");
// $pdf->SetFont('Arial', '', 8);
// $pdf->Cell(30, 5, utf8_decode(isset($datoven["nombre_usuario"]) ? $datoven["nombre_usuario"] : '') , 0, 1, "L");

// TITULOS DEL REPORTE

$pdf->SetXY(10, 50);
$pdf->SetFont('Arial', 'B', 7);
$pdf->MultiCell(10, 5, 'Cant.', 1, 'C');
$pdf->SetXY(20, 50);
$pdf->MultiCell(30, 5, 'Codigo', 1, "C");
$pdf->SetXY(50, 50);
$pdf->MultiCell(70, 5, utf8_decode('Descripcion'), 1, "C");
$pdf->SetXY(120, 50);
$pdf->MultiCell(25, 5, utf8_decode('Precio Uni. Bs.'), 1, "C");
$pdf->SetXY(145, 50);
$pdf->MultiCell(55, 5, utf8_decode('Total a Cobrar'), 1, "C");


$pdf->Line(10, 7, 205, 7); //horizontal superior
$pdf->Line(10, 30, 205, 30); //horizontal dos
$pdf->Line(10, 50, 205, 50); //horizontal tres
$pdf->Line(10, 111, 205, 111); //horizontal cuatro
//$pdf->Line(10, 138, 205, 138); //horizontal cinco
// $pdf->Line(10, 113, 205, 113); //horizontal seis

$queryDetalle = $dbh->prepare("
SELECT
    dp.codigo_producto,
    p.nombre,
    dp.cantidad,
    dp.precio,
    dp.total_producto
FROM detalle_proforma dp
JOIN productos p ON dp.codigo_producto = p.codigo_producto
WHERE dp.nro_boleta_pro = :codigo
ORDER BY dp.detalle_proforma_id
");
$queryDetalle->execute([':codigo' => $codigo]);
$resultados = $queryDetalle->fetchAll(PDO::FETCH_ASSOC);

if (!$resultados) {
    die("Error: La proforma no tiene productos registrados.");
}

$total = 0;
foreach ($resultados as $registro) {
  $valorUnitario = number_format((float)$registro["precio"], 2);
  $precioTotal = number_format((float)$registro["total_producto"], 2);
  $total = round($total + (float)$registro["total_producto"], 2);

  $pdf->SetFont('Arial', '', 7);
  $pdf->Cell(10, 5, $registro['cantidad'], 0, 0, 'C');
  $pdf->SetFont('Arial', '', 6);
  $pdf->Cell(30, 5, $registro['codigo_producto'], 0, 0, 'L');
  if (strlen($registro['nombre']) > 60) {
    $pdf->SetFont('Arial', '', 6);
  } else {
    $pdf->SetFont('Arial', '', 7);
  }
  $pdf->Cell(70, 5, utf8_decode($registro['nombre']), 0, 0, 'L');
  $pdf->Cell(25, 5, $valorUnitario, 0, 0, 'R');
  $pdf->Cell(55, 5, $precioTotal, 0, 1, 'R');
}

//CONVERTIMOS TOTALES A LETRAS
include('conversion.php');
require_once 'numeroaletras.php';

//llamamos a la(s) clases
$modelonumero = new modelonumero();
$numeroaletras = new numeroaletras();

$letra = $numeroaletras->convertir($total, 'bolivianos', 'centavos');

//COMO EL PIE DE LA NOTA
$pdf->SetXY(10, 112);
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(6, 5, utf8_decode('Son: '), 0, 0, 'L');
$pdf->SetFont('Arial', '', 6);
$pdf->Cell(100, 5, utf8_decode($letra), 0, 0, 'L');
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(20, 5, utf8_decode('TOTALES '), 0, 0, 'L');
$pdf->Cell(67, 5, number_format($total, 2) . ' Bs.', 0, 1, 'R');
$pdf->SetXY(105, 139);
$pdf->MultiCell(90, 3, utf8_decode((string)$obs), 0, "L");
$pdf->Output();