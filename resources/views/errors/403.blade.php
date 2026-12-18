@extends('errors.layout')
@section('code', '403')
@section('title', __('You do not have permission'))
@section('message', $exception?->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : __('Your role does not allow this page. Ask an administrator if you need access.'))
