<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Models\UserModel;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var array
     */
    protected $helpers = ['fungsi_helper'];

    /**
     * Constructor.
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        //Lokalisasi format bulan ke Indonesia
        setlocale(LC_ALL, 'id-ID');

        $router = service('router');

        //Update last seen setiap user pindah halaman
        if (isset($_SESSION['id']) && $router->controllerName() != "\App\Controllers\Chat") {
            $db = \Config\Database::connect();
            $db->query("UPDATE users SET last_seen = NOW() WHERE id=" . session('id'));
        }
        if (!in_array($router->controllerName(), [
            "\App\Controllers\Validate",
            "\App\Controllers\Chatbot",
            "\App\Controllers\Simasterapi",
        ])) {
            if ($router->controllerName() != "\App\Controllers\Auth" && empty(session('logged_in')) && !is_cli()) {
                // Hentikan di sini supaya method controller tidak ikut dijalankan.
                $response->redirect(site_url('auth'))->send();
                exit;
            } elseif ($router->controllerName() == "\App\Controllers\Auth" && session('logged_in')) {
                $response->redirect(site_url('home'));
            }
        }

        helper(['fungsi_helper']);
        // E.g.: $this->session = \Config\Services::session();
    }
}