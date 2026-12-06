<?php

namespace AbdullahDheir\Mapit\Detect;

enum FrontendTool: string
{
    case Vite = 'vite';
    case Mix = 'mix';
    case Webpack = 'webpack';
    case None = 'none';
}
