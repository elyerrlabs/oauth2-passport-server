<?php

namespace App\Http\Controllers\Api\Credentials;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use App\Repositories\Traits\Scopes;

final class ValidationController extends ApiController
{
    use Scopes;

    public function __construct()
    {
        //headers
        $scopes = request()->header('X-SCOPES');

        $this->middleware('auth:api')->except('checkClientCredentials');

        $this->middleware('scope:' . $scopes)->only('checkAnyScope');
        $this->middleware('scopes:' . $scopes)->only('checkAllScope');

        if (isset($scopes)) {
            $this->middleware('client:' . $scopes)->only('checkClientCredentials');
        } else {
            $this->middleware('client')->only('checkClientCredentials');
        }
    }

    /**
     * Gateway to verify if a user is authenticated. 
     * This request includes Authorization headers.
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    public function checkAuthentication(Request $request)
    {
    }

    /**
     * Gateway to verify if at least one scope is present. 
     * This request includes Authorization and X-SCOPES headers.
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    public function checkAnyScope(Request $request)
    {
    }

    /**
     * Gateway to verify if all scopes are present. 
     * This request includes Authorization and X-SCOPES headers.
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    public function checkAllScope(Request $request)
    {
    }

    /**
     * Gateway to verify if client credentials are correct. 
     * This request includes Authorization header and optionally X-SCOPES header.
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    public function checkClientCredentials(Request $request)
    {
    }

    /**
     * Gateway to verify whether the user is authorized to perform an action.
     * This request includes Authorization header and optionally X-SCOPE header.
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response
     */
    public function checkToken(Request $request)
    {
        $scope = $request->header('X-SCOPE');

        if (request()->user()->tokenCan($scope)) {
            return response(null, 200);
        }

        return response(null, 403);
    }

    /**
     * Show user information
     * @param \Illuminate\Http\Request $request
     */
    public function user(Request $request)
    {
        return $this->authenticated_user();
    }


    /**
     * List scopes for authenticated user
     * @return \Illuminate\Database\Eloquent\Collection<int, \Laravel\Passport\Scope>|\Illuminate\Support\Collection<int, \Laravel\Passport\Scope>
     */
    public function access()
    {
        return $this->scopes(true, false);
    }
}
