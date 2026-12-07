<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class TablaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
    }

    public function test_la_portada_muestra_el_formulario(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Convierte tus tablas a cualquier formato')
            ->assertSee('Probar con un archivo de ejemplo');
    }

    public function test_importa_un_csv_separado_por_punto_y_coma(): void
    {
        $this->importar('clientes.csv', "Nombre;Comuna;Monto\nAna Pérez;Ñuñoa;15000\nLuis Soto;Maipú;8000\n")
            ->assertRedirect(route('datos'));

        $this->get(route('datos'))
            ->assertOk()
            ->assertSee('clientes')
            ->assertSeeInOrder(['Nombre', 'Comuna', 'Monto', 'Ana Pérez', 'Ñuñoa', '15000'])
            ->assertSee('2 filas');
    }

    public function test_carga_el_archivo_de_ejemplo(): void
    {
        $this->post(route('ejemplo'))->assertRedirect(route('datos'));

        $this->get(route('datos'))
            ->assertOk()
            ->assertSee('Ventas de ejemplo')
            ->assertSeeInOrder(['Fecha', 'Cliente', 'Producto', 'Total']);
    }

    public function test_importa_un_json_con_lista_de_objetos(): void
    {
        $json = json_encode(['data' => [
            ['nombre' => 'Ana', 'edad' => 31],
            ['nombre' => 'Luis', 'ciudad' => 'Talca'],
        ]]);

        $this->importar('personas.json', $json)->assertRedirect(route('datos'));

        $this->get(route('datos'))
            ->assertSeeInOrder(['nombre', 'edad', 'ciudad', 'Ana', '31', 'Luis', 'Talca']);
    }

    public function test_de_un_excel_con_mas_de_4_columnas_usa_las_primeras_4(): void
    {
        $this->importarArchivo($this->excel([
            ['A', 'B', 'C', 'D', 'E', 'F'],
            [1, 2, 3, 4, 5, 6],
        ]))->assertRedirect(route('datos'));

        $this->get(route('datos'))
            ->assertSeeInOrder(['A', 'B', 'C', 'D'])
            ->assertDontSee('>E</th>', false)
            ->assertSee('El archivo tenía 6 columnas. Esta demo usa las primeras 4.');
    }

    public function test_las_fechas_de_excel_se_leen_como_se_ven_y_los_numeros_siguen_siendo_numeros(): void
    {
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        $hoja->fromArray([['Fecha', 'Código', 'Total'], [46096, '007', '=10*150']]);
        $hoja->getStyle('A2')->getNumberFormat()->setFormatCode('dd-mm-yyyy');

        $this->importarArchivo($this->guardarExcel($libro));

        $this->assertSame(
            [['Fecha' => '15-03-2026', 'Código' => '007', 'Total' => 1500]],
            json_decode($this->get(route('exportar', 'json'))->streamedContent(), true),
        );
    }

    public function test_rechaza_formatos_no_soportados(): void
    {
        $this->importarArchivo(UploadedFile::fake()->create('foto.png', 10, 'image/png'))
            ->assertSessionHasErrors(['archivo' => 'Formato no soportado. Usa Excel (.xlsx, .xls), ODS, CSV o JSON.']);
    }

    public function test_rechaza_un_archivo_sin_filas_de_datos(): void
    {
        $this->importar('vacio.csv', "Solo,Encabezados\n")
            ->assertRedirect(route('inicio'))
            ->assertSessionHasErrors('archivo');
    }

    public function test_rechaza_un_json_invalido(): void
    {
        $this->importar('roto.json', '{no es json')
            ->assertSessionHasErrors(['archivo' => 'El archivo JSON no es válido.']);
    }

    public function test_sin_tabla_importada_vuelve_a_la_portada(): void
    {
        $this->get(route('datos'))->assertRedirect(route('inicio'));
        $this->get(route('exportar', 'xlsx'))->assertRedirect(route('inicio'));
    }

    public function test_exporta_a_word(): void
    {
        $this->importar('clientes.csv', "Nombre,Comuna\nAna Pérez,Ñuñoa\n");

        $respuesta = $this->get(route('exportar', 'docx'))->assertOk()->assertDownload('clientes.docx');

        $zip = new ZipArchive;
        $zip->open($respuesta->baseResponse->getFile()->getPathname());
        $documento = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('Ana Pérez', $documento);
        $this->assertStringContainsString('Ñuñoa', $documento);
    }

    public function test_exporta_a_excel_y_se_puede_volver_a_leer(): void
    {
        $this->importar('clientes.csv', "Nombre,Monto\nAna,15000\n");

        $respuesta = $this->get(route('exportar', 'xlsx'))->assertOk()->assertDownload('clientes.xlsx');

        $hoja = IOFactory::load($respuesta->baseResponse->getFile()->getPathname())->getActiveSheet();

        $this->assertSame([['Nombre', 'Monto'], ['Ana', 15000]], $hoja->toArray(null, false, false));
    }

    public function test_un_texto_que_parece_formula_se_exporta_como_texto(): void
    {
        $this->importar('datos.json', json_encode([['dato' => '=1+1']]));

        $respuesta = $this->get(route('exportar', 'xlsx'));
        $celda = IOFactory::load($respuesta->baseResponse->getFile()->getPathname())->getActiveSheet()->getCell('A2');

        $this->assertFalse($celda->isFormula());
        $this->assertSame('=1+1', $celda->getValue());
    }

    public function test_exporta_a_csv_con_bom_para_excel(): void
    {
        $this->importar('clientes.csv', "Nombre;Comuna\nAna;Ñuñoa\n");

        $respuesta = $this->get(route('exportar', 'csv'))->assertOk()->assertDownload('clientes.csv');
        $contenido = file_get_contents($respuesta->baseResponse->getFile()->getPathname());

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('"Ana","Ñuñoa"', $contenido);
    }

    public function test_exporta_a_json(): void
    {
        $this->importar('clientes.csv', "Nombre,Monto\nAna,15000\n");

        $respuesta = $this->get(route('exportar', 'json'))->assertOk()->assertDownload('clientes.json');

        $this->assertSame([['Nombre' => 'Ana', 'Monto' => 15000]], json_decode($respuesta->streamedContent(), true));
    }

    public function test_exporta_a_pdf(): void
    {
        $this->importar('clientes.csv', "Nombre,Monto\nAna,15000\n");

        $respuesta = $this->get(route('exportar', 'pdf'))->assertOk()->assertDownload('clientes.pdf');

        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_no_acepta_otros_formatos_de_descarga(): void
    {
        $this->importar('clientes.csv', "Nombre\nAna\n");

        $this->get('/exportar/exe')->assertNotFound();
    }

    public function test_importar_otro_archivo_borra_el_anterior(): void
    {
        $this->importar('clientes.csv', "Nombre\nAna\n");
        $this->assertCount(1, Storage::files('tablas'));

        $this->post(route('cerrar'))->assertRedirect(route('inicio'));

        $this->assertCount(0, Storage::files('tablas'));
        $this->get(route('datos'))->assertRedirect(route('inicio'));
    }

    public function test_un_visitante_no_ve_la_tabla_de_otro(): void
    {
        $this->importar('privado.csv', "Secreto\nclave123\n");

        $this->flushSession();

        $this->get(route('datos'))->assertRedirect(route('inicio'));
    }

    public function test_el_comando_de_limpieza_borra_solo_las_tablas_antiguas(): void
    {
        Storage::put('tablas/antigua.json', '{}');
        touch(Storage::path('tablas/antigua.json'), now()->subHours(2)->getTimestamp());
        Storage::put('tablas/reciente.json', '{}');

        $this->artisan('tablas:limpiar')->expectsOutput('Tablas borradas: 1')->assertSuccessful();

        $this->assertSame(['tablas/reciente.json'], Storage::files('tablas'));
    }

    private function importar(string $nombre, string $contenido): TestResponse
    {
        return $this->importarArchivo(UploadedFile::fake()->createWithContent($nombre, $contenido));
    }

    private function importarArchivo(UploadedFile $archivo): TestResponse
    {
        return $this->post(route('importar'), ['archivo' => $archivo]);
    }

    /**
     * @param  list<list<mixed>>  $filas
     */
    private function excel(array $filas): UploadedFile
    {
        $libro = new Spreadsheet;
        $libro->getActiveSheet()->fromArray($filas);

        return $this->guardarExcel($libro);
    }

    private function guardarExcel(Spreadsheet $libro): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'prueba').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return new UploadedFile($ruta, 'tabla.xlsx', null, null, true);
    }
}
