<?php


namespace app\admin\controller\system;
use app\admin\service\SitemapService;


class Sitemap
{
    public function index(SitemapService $sitemapService)
    {
        return json($sitemapService->getList(input('param.')));
    }
    public function preview(SitemapService $sitemapService)
    {
        return json($sitemapService->preview(input('param.')));
    }
    public function generate(SitemapService $sitemapService)
    {
        return json($sitemapService->generate(input('param.')));
    }
    public function download(SitemapService $sitemapService)
    {
        return json($sitemapService->download(input('param.')));
    }
    public function del(SitemapService $sitemapService)
    {
        return json($sitemapService->del(input('param.')));
    }

    /**
     * 添加
     */
    public function add(SitemapService $sitemapService)
    {
        if (request()->isPost()) {

            return json($sitemapService->addSiteMap(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(SitemapService $sitemapService)
    {
        if (request()->isPost()) {

            return json($sitemapService->editSiteMap(input('post.')));
        }
    }

    public function submitBaidu(SitemapService $sitemapService)
    {
        if (request()->isPost()) {

            return json($sitemapService->getBaiduSubmitUrl(input('post.')));
        }
    }



}